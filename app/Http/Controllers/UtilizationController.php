<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\Utilization;
use App\Models\UtilizationItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UtilizationController extends Controller
{
    /**
     * Render utilizations listing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('utilizations.index', [
            'utilizations' => Utilization::with('demand', 'site.project', 'project', 'user', 'approver', 'items')
                ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0]))
                ->latest('date')->latest('id')->get(),
        ]);
    }

    /**
     * Render utilization ledger with demand comparison.
     */
    public function ledger(Request $request): View
    {
        $user = $request->user();

        $utilizations = Utilization::with('demand', 'site.project', 'project', 'user', 'approver', 'items')
            ->with('demand.items')
            ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0]))
            ->latest('date')->latest('id')->get();

        return view('utilizations.ledger', [
            'utilizations' => $utilizations,
        ]);
    }

    /**
     * Render new utilization form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        return view('utilizations.form', [
            'utilization' => null,
            'items' => collect(),
        ]);
    }

    /**
     * Store a new utilization with line items.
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
        }

        if (($validated['status'] ?? 'pending') !== 'pending' && ! $request->user()->canApproveOperationally()) {
            return back()->with('error', 'Only a Project Manager or an Administrator can set an operational approval status.')->withInput();
        }

        $scopeDemand = Demand::find($validated['demand_id']);
        if ($scopeDemand && ! $request->user()->canAccessSite((int) $scopeDemand->site_id)) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput();
        }

        try {
            $utilization = DB::transaction(function () use ($validated, $request): Utilization {
                $demand = Demand::findOrFail($validated['demand_id']);

                $utilization = Utilization::create([
                    'code' => 'TMP-'.uniqid(),
                    'demand_id' => $demand->id,
                    'project_id' => $demand->project_id,
                    'site_id' => $demand->site_id,
                    'user_id' => $request->user()->id,
                    'total_amount' => $this->itemsTotal($validated) ?? (float) $validated['total_amount'],
                    'date' => $validated['date'],
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? 'pending',
                    ...$this->approvalAttributes($validated, $request),
                ]);

                $utilization->assignGeneratedCode();
                $this->syncItems($utilization, $validated['items'] ?? []);

                return $utilization;
            });

            return redirect()
                ->route('utilizations.show', $utilization->id)
                ->with('success', "Utilization {$utilization->code} created successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single utilization breakdown.
     */
    public function show(Request $request, int $id): View
    {
        $utilization = Utilization::with('demand', 'site.project', 'project', 'user', 'approver', 'items')->findOrFail($id);

        $user = $request->user();
        abort_unless(
            $user->seesAllSites()
                || $user->canAccessSite((int) $utilization->site_id)
                || $utilization->user_id === $user->id,
            403
        );

        return view('utilizations.show', [
            'utilization' => $utilization,
            'items' => $utilization->items,
        ]);
    }

    /**
     * Render utilization edit form.
     */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        if ($request->user()->isSiteManager()) {
            return redirect()->route('utilizations.show', $id)->with('error', 'Site Managers cannot edit utilizations.');
        }

        $utilization = Utilization::with('items')->findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $utilization->site_id), 403);

        return view('utilizations.form', [
            'utilization' => $utilization,
            'items' => $utilization->items,
        ]);
    }

    /**
     * Update a utilization and sync its line items.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        if ($request->user()->isSiteManager()) {
            return back()->with('error', 'Site Managers cannot edit utilizations.');
        }

        $utilization = Utilization::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $utilization->site_id), 403);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if (($validated['status'] ?? $utilization->status) !== 'pending' && ! $request->user()->canApproveOperationally()) {
            return back()->with('error', 'Only a Project Manager or an Administrator can change an operational approval status.')->withInput();
        }

        $scopeDemand = Demand::find($validated['demand_id']);
        if ($scopeDemand && ! $request->user()->canAccessSite((int) $scopeDemand->site_id)) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput();
        }

        try {
            DB::transaction(function () use ($utilization, $validated, $request): void {
                $demand = Demand::findOrFail($validated['demand_id']);

                $utilization->update([
                    'demand_id' => $demand->id,
                    'project_id' => $demand->project_id,
                    'site_id' => $demand->site_id,
                    'total_amount' => $this->itemsTotal($validated) ?? (float) $validated['total_amount'],
                    'date' => $validated['date'],
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? $utilization->status,
                    ...$this->approvalAttributes($validated, $request, $utilization),
                ]);

                $this->syncItems($utilization, $validated['items'] ?? []);
            });

            return redirect()
                ->route('utilizations.show', $utilization->id)
                ->with('success', "Utilization {$utilization->code} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Approve or reject a pending utilization with reviewer remarks.
     */
    public function review(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        $utilization = Utilization::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $utilization->site_id), 403);

        $validator = Validator::make($request->all(), [
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'review_remarks' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($utilization->user_id === $request->user()->id) {
            return back()->with('error', 'You cannot review a utilization you submitted yourself.');
        }

        if ($utilization->status !== 'pending') {
            return back()->with('error', 'This utilization has already been reviewed.');
        }

        try {
            $utilization->update([
                'status' => $validated['decision'],
                'approved_by_user_id' => $request->user()->id,
                'approved_at' => now(),
                'review_remarks' => $validated['review_remarks'],
            ]);

            return redirect()
                ->route('utilizations.show', $utilization->id)
                ->with('success', "Utilization {$utilization->code} {$validated['decision']} successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a utilization and its line items.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        $utilization = Utilization::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $utilization->site_id), 403);

        try {
            DB::transaction(function () use ($utilization): void {
                $utilization->items()->delete();
                $utilization->delete();
            });

            return redirect()
                ->route('utilizations.index')
                ->with('success', "Utilization {$utilization->code} has been deleted.");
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
            'demand_id' => ['required', 'integer', 'exists:demands,id'],
            'date' => ['required', 'date'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'string', 'in:pending,approved,rejected,closed'],
            'items' => ['nullable', 'array'],
            'items.*.head' => ['required', 'string', 'max:190'],
            'items.*.vendor' => ['nullable', 'string', 'max:190'],
            'items.*.date' => ['nullable', 'date'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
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
    private function approvalAttributes(array $validated, Request $request, ?Utilization $utilization = null): array
    {
        if (($validated['status'] ?? 'pending') !== 'approved') {
            return [];
        }

        if ($utilization?->approved_by_user_id !== null) {
            return [];
        }

        return [
            'approved_by_user_id' => $request->user()->id,
            'approved_at' => now(),
        ];
    }

    /**
     * Replace the utilization's line items with the submitted set.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Utilization $utilization, array $items): void
    {
        $utilization->items()->delete();

        foreach ($items as $item) {
            UtilizationItem::create([
                'utilization_id' => $utilization->id,
                'head' => $item['head'],
                'vendor' => $item['vendor'] ?? null,
                'date' => $item['date'] ?? null,
                'rate' => $item['rate'],
                'quantity' => $item['quantity'],
                'amount' => round(((float) $item['rate']) * ((float) $item['quantity']), 2),
                'description' => $item['description'] ?? null,
            ]);
        }
    }
}
