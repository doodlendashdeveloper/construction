<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Support\MediaStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SiteRequestController extends Controller
{
    /**
     * Render site requests listing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('requests.index', [
            'requests' => SiteRequest::with('site', 'requester', 'reviewer', 'mediaAttachments')
                ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0]))
                ->latest('submitted_at')->get(),
        ]);
    }

    /**
     * Render new site request form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        return view('requests.create', [
            'sites' => $request->user()->visibleSites(),
        ]);
    }

    /**
     * Render site request edit form.
     */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        if ($request->user()->isSiteManager()) {
            return redirect()->route('requests.show', $id)->with('error', 'Site Managers cannot edit requests.');
        }

        $siteRequest = SiteRequest::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $siteRequest->site_id), 403);

        if ($siteRequest->status !== 'pending') {
            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('error', 'Only pending requests can be edited.');
        }

        $sites = $request->user()->visibleSites();

        if (! $sites->contains('id', $siteRequest->site_id)) {
            $sites->push(Site::with('project')->findOrFail($siteRequest->site_id));
        }

        return view('requests.edit', [
            'requestItem' => $siteRequest,
            'sites' => $sites,
        ]);
    }

    /**
     * Update a pending site request.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        if ($request->user()->isSiteManager()) {
            return back()->with('error', 'Site Managers cannot edit requests.');
        }

        $siteRequest = SiteRequest::findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $siteRequest->site_id), 403);

        if ($siteRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be edited.');
        }

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput();
        }

        try {
            $siteRequest->update($validated);

            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('success', "Request {$siteRequest->code} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a pending site request and its attachments.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        if ($request->user()->isSiteManager()) {
            return back()->with('error', 'Site Managers cannot delete requests.');
        }

        $siteRequest = SiteRequest::with('mediaAttachments')->findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $siteRequest->site_id), 403);

        if ($siteRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be deleted. Reviewed requests are kept for audit.');
        }

        try {
            DB::transaction(function () use ($siteRequest): void {
                $siteRequest->mediaAttachments()->delete();
                $siteRequest->delete();
            });

            return redirect()
                ->route('requests.index')
                ->with('success', "Request {$siteRequest->code} has been deleted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store a new site request with supporting attachments.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canSubmitOperational(), 403);

        $validator = Validator::make($request->all(), [
            ...$this->rules(),
            'media_base64' => ['nullable', 'array', 'max:10'],
            'media_base64.*.data' => ['required', 'string', 'max:35000000'],
            'media_base64.*.type' => ['required', 'string', 'in:photo,video,pdf'],
            'media_base64.*.name' => ['nullable', 'string', 'max:255'],
            'media_base64.*.mime' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('media_base64'));
        }

        $validated = $validator->validated();

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput($request->except('media_base64'));
        }

        try {
            $siteRequest = DB::transaction(function () use ($validated, $request): SiteRequest {
                $siteRequest = SiteRequest::create([
                    'code' => 'TMP-'.uniqid(),
                    'site_id' => $validated['site_id'],
                    'category' => $validated['category'],
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'priority' => $validated['priority'],
                    'status' => 'pending',
                    'requested_by_user_id' => $request->user()->id,
                    'submitted_at' => now(),
                ]);

                $siteRequest->assignGeneratedCode();

                MediaStore::persistUploads($request, [
                    'site_id' => $siteRequest->site_id,
                    'site_request_id' => $siteRequest->id,
                    'user_id' => $request->user()->id,
                ]);

                return $siteRequest;
            });

            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('success', "Request {$siteRequest->code} submitted for review.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput($request->except('media_base64'));
        }
    }

    /**
     * Render site request detail and review panel.
     */
    public function show(Request $request, int $id): View
    {
        $requestItem = SiteRequest::with('site', 'requester', 'reviewer', 'mediaAttachments')->findOrFail($id);

        $user = $request->user();
        abort_unless(
            $user->seesAllSites()
                || $user->canAccessSite((int) $requestItem->site_id)
                || $requestItem->requested_by_user_id === $user->id,
            403
        );

        $history = collect([
            [
                'action' => 'Request Submitted',
                'remarks' => 'Submitted by '.$requestItem->requested_by.' for review.',
                'timestamp' => $requestItem->submitted_at ?? $requestItem->created_at?->format('Y-m-d H:i'),
                'actor' => $requestItem->requested_by,
            ],
        ]);

        if ($requestItem->status !== 'pending' && $requestItem->reviewed_at !== null) {
            $history->push([
                'action' => ucfirst($requestItem->status).' by Reviewer',
                'remarks' => $requestItem->review_remarks,
                'timestamp' => $requestItem->reviewed_at->format('Y-m-d H:i'),
                'actor' => $requestItem->reviewer_name ?? 'Reviewer',
            ]);
        }

        return view('requests.show', [
            'requestItem' => $requestItem,
            'requestHistory' => $history->all(),
        ]);
    }

    /**
     * Approve or reject a site request with reviewer remarks.
     */
    public function review(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canApproveOperationally(), 403);

        $validator = Validator::make($request->all(), [
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'hod_remarks' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $siteRequest = SiteRequest::findOrFail($id);

        if ($siteRequest->requested_by_user_id === $request->user()->id) {
            return back()->with('error', 'You cannot review a request you submitted yourself.');
        }

        if (! $request->user()->canAccessSite((int) $siteRequest->site_id)) {
            abort(403);
        }

        if ($siteRequest->status !== 'pending') {
            return back()->with('error', 'This request has already been reviewed.');
        }

        try {
            $siteRequest->update([
                'status' => $validated['decision'],
                'reviewed_by_user_id' => $request->user()->id,
                'review_remarks' => $validated['hod_remarks'],
                'reviewed_at' => now(),
            ]);

            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('success', "Request {$siteRequest->code} {$validated['decision']} successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'category' => ['required', 'string', Rule::in(Setting::list('requests.categories'))],
            'title' => ['required', 'string', 'max:190'],
            'priority' => ['required', 'string', Rule::in(Setting::list('requests.priorities'))],
            'description' => ['required', 'string', 'max:10000'],
        ];
    }
}
