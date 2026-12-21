<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\DemandItem;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DemandController extends Controller
{
    /**
     * Render demands listing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('demands.index', [
            'demands' => Demand::with('site.project', 'creator', 'approver', 'items', 'utilizations')
                ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0]))
                ->latest('date')->latest('id')->get(),
        ]);
    }

    /**
     * Render demand ledger with utilization comparison.
     */
    public function ledger(Request $request): View
    {
        $user = $request->user();

        $demands = Demand::with('site.project', 'creator', 'approver', 'items', 'utilizations.items')
            ->withSum(['utilizations as utilized_sum' => fn ($q) => $q->where('status', 'approved')], 'total_amount')
            ->withCount(['utilizations as utilizations_count' => fn ($q) => $q->where('status', 'approved')])
            ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0]))
            ->latest('date')->latest('id')->get();

        return view('demands.ledger', [
            'demands' => $demands,
        ]);
    }

    /**
     * Render new demand form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        return view('demands.form', [
            'demand' => null,
            'items' => collect(),
            'sites' => $request->user()->visibleSites(),
        ]);
    }

    /**
     * Store a new demand with line items.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($request->user()->isSiteManager()) {
            $validated['status'] = 'pending';
            $validated['approved_amount'] = null;
            $validated['wallet_amount'] = 0;
            $validated['payment_mode'] = null;
        }

        if (($validated['status'] ?? 'pending') !== 'pending' && ! $request->user()->canApproveOperationally()) {
            return back()->with('error', 'Only a Project Manager or an Administrator can set an operational approval status.')->withInput();
        }

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput();
        }

        try {
            $demand = DB::transaction(function () use ($validated, $request): Demand {
                $site = Site::findOrFail($validated['site_id']);

                $demand = Demand::create([
                    'code' => 'TMP-'.uniqid(),
                    'project_id' => $site->project_id,
                    'site_id' => $site->id,
                    'date' => $validated['date'],
                    'amount' => $this->itemsTotal($validated) ?? (float) $validated['amount'],
                    'approved_amount' => $validated['approved_amount'] ?? null,
                    'wallet_amount' => $validated['wallet_amount'] ?? 0,
                    'payment_mode' => $validated['payment_mode'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? 'pending',
                    'created_by_user_id' => $request->user()->id,
                    ...$this->approvalAttributes($validated, $request),
                ]);

                $demand->assignGeneratedCode();
                $this->syncItems($demand, $validated['items'] ?? []);

                return $demand;
            });

            return redirect()
                ->route('demands.show', $demand->id)
                ->with('success', "Demand {$demand->code} created successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single demand breakdown.
     */
    public function show(Request $request, int $id): View
    {
        $demand = Demand::with('site.project', 'creator', 'approver', 'items', 'utilizations')->findOrFail($id);

        $user = $request->user();
        abort_unless(
            $user->seesAllSites()
                || $user->canAccessSite((int) $demand->site_id)
                || $demand->created_by_user_id === $user->id,
            403
        );

        return view('demands.show', [
            'demand' => $demand,
            'items' => $demand->items,
        ]);
    }

    /**
     * Return demand details as JSON for AJAX preview.
     */
    public function details(Request $request, int $id): JsonResponse
    {
        $demand = Demand::with('site.project', 'items')
            ->withSum(['utilizations as utilized_sum' => fn ($q) => $q->where('status', 'approved')], 'total_amount')
            ->findOrFail($id);

        $user = $request->user();
        abort_unless(
            $user->seesAllSites()
                || $user->canAccessSite((int) $demand->site_id)
                || $demand->created_by_user_id === $user->id,
            403
        );

        return response()->json([
            'id' => $demand->id,
            'code' => $demand->code,
            'site_name' => $demand->site_name,
            'project_name' => $demand->project_name,
            'amount' => (float) $demand->amount,
            'approved_amount' => $demand->approved_amount === null ? null : (float) $demand->approved_amount,
            'wallet_amount' => (float) $demand->wallet_amount,
            'payment_mode' => $demand->payment_mode,
            'status' => $demand->status,
            'utilized' => (float) ($demand->utilized_sum ?? 0),
            'items' => $demand->items->map(fn ($item) => [
                'head' => $item->getRawOriginal('head'),
                'vendor' => $item->getRawOriginal('vendor'),
                'amount' => (float) $item->getRawOriginal('amount'),
            ])->values()->all(),
        ]);
    }

    /**
     * Render demand edit form.
     */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        if ($request->user()->isSiteManager()) {
            return redirect()->route('demands.show', $id)->with('error', 'Site Managers cannot edit demands.');
        }

        $demand = Demand::with('items')->findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $demand->site_id), 403);

        $sites = $request->user()->visibleSites();

        if (! $sites->contains('id', $demand->site_id)) {
            $sites->push(Site::with('project')->findOrFail($demand->site_id));
        }

        return view('demands.form', [
            'demand' => $demand,
            'items' => $demand->items,
            'sites' => $sites,
        ]);
    }

    /**
     * Update a demand and sync its line items.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        if ($request->user()->isSiteManager()) {
            return back()->with('error', 'Site Managers cannot edit demands.');
        }

        $demand = Demand::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $demand->site_id), 403);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($request->user()->isSiteManager()) {
            $validated['status'] = $demand->status;
            $validated['approved_amount'] = $demand->approved_amount;
            $validated['wallet_amount'] = $demand->wallet_amount;
            $validated['payment_mode'] = $demand->payment_mode;
        }

        if (($validated['status'] ?? $demand->status) !== 'pending' && ! $request->user()->canApproveOperationally()) {
            return back()->with('error', 'Only a Project Manager or an Administrator can change an operational approval status.')->withInput();
        }

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput();
        }

        try {
            DB::transaction(function () use ($demand, $validated, $request): void {
                $site = Site::findOrFail($validated['site_id']);

                $demand->update([
                    'project_id' => $site->project_id,
                    'site_id' => $site->id,
                    'date' => $validated['date'],
                    'amount' => $this->itemsTotal($validated) ?? (float) $validated['amount'],
                    'approved_amount' => $validated['approved_amount'] ?? null,
                    'wallet_amount' => $validated['wallet_amount'] ?? 0,
                    'payment_mode' => $validated['payment_mode'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? $demand->status,
                    ...$this->approvalAttributes($validated, $request, $demand),
                ]);

                $this->syncItems($demand, $validated['items'] ?? []);
            });

            return redirect()
                ->route('demands.show', $demand->id)
                ->with('success', "Demand {$demand->code} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Approve or reject a pending demand with reviewer remarks.
     */
    public function review(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        $demand = Demand::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $demand->site_id), 403);

        $validator = Validator::make($request->all(), [
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'review_remarks' => ['required', 'string', 'max:2000'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($demand->created_by_user_id === $request->user()->id) {
            return back()->with('error', 'You cannot review a demand you submitted yourself.');
        }

        if ($demand->status !== 'pending') {
            return back()->with('error', 'This demand has already been reviewed.');
        }

        try {
            $approved = $validated['decision'] === 'approved';

            $demand->update([
                'status' => $validated['decision'],
                'approved_amount' => $approved
                    ? ($validated['approved_amount'] ?? $demand->amount)
                    : $demand->approved_amount,
                'approved_by_user_id' => $request->user()->id,
                'approved_at' => now(),
                'review_remarks' => $validated['review_remarks'],
            ]);

            return redirect()
                ->route('demands.show', $demand->id)
                ->with('success', "Demand {$demand->code} {$validated['decision']} successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a demand and its line items.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        $demand = Demand::with('utilizations')->findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $demand->site_id), 403);

        if ($demand->utilizations->isNotEmpty()) {
            return back()->with('error', "Demand {$demand->code} cannot be deleted because utilizations are linked to it.");
        }

        try {
            DB::transaction(function () use ($demand): void {
                $demand->items()->delete();
                $demand->delete();
            });

            return redirect()
                ->route('demands.index')
                ->with('success', "Demand {$demand->code} has been deleted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'wallet_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'string', 'in:pending,approved,rejected,closed'],
            'items' => ['nullable', 'array'],
            'items.*.head' => ['required', 'string', 'max:190'],
            'items.*.vendor' => ['nullable', 'string', 'max:190'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Sum validated line-item amounts (rate × quantity).
     *
     * @param  array<string, mixed>  $validated
     */
    private function itemsTotal(array $validated): ?float
    {
        $items = $validated['items'] ?? [];

        if ($items === []) {
            return null;
        }

        return round(collect($items)->sum(
            fn (array $item): float => (float) $item['rate'] * (float) $item['quantity']
        ), 2);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function approvalAttributes(array $validated, Request $request, ?Demand $demand = null): array
    {
        if (($validated['status'] ?? 'pending') !== 'approved') {
            return [];
        }

        if ($demand?->approved_by_user_id !== null) {
            return [];
        }

        return [
            'approved_by_user_id' => $request->user()->id,
            'approved_at' => now(),
        ];
    }

    /**
     * Replace the demand's line items with the submitted set.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Demand $demand, array $items): void
    {
        $demand->items()->delete();

        foreach ($items as $item) {
            DemandItem::create([
                'demand_id' => $demand->id,
                'head' => $item['head'],
                'vendor' => $item['vendor'] ?? null,
                'rate' => $item['rate'],
                'quantity' => $item['quantity'],
                'amount' => round(((float) $item['rate']) * ((float) $item['quantity']), 2),
            ]);
        }
    }
}
