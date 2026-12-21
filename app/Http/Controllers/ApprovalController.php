<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\SiteRequest;
use App\Models\Utilization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    /**
     * Render the operational approval queue. Project Managers and Admins
     * approve; other management roles get a read-only view.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->canApproveOperationally() || $request->user()->isManagement(), 403);

        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);

        return view('approvals.index', [
            'requests' => SiteRequest::with('site.project', 'requester')
                ->where('status', 'pending')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('submitted_at')->get(),
            'demands' => Demand::with('site.project', 'creator', 'items')
                ->where('status', 'pending')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('date')->latest('id')->get(),
            'utilizations' => Utilization::with('demand', 'site.project', 'user', 'items')
                ->where('status', 'pending')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('date')->latest('id')->get(),
        ]);
    }

    /**
     * Render reviewed approval history across requests, demands and utilizations.
     */
    public function history(Request $request): View
    {
        abort_unless($request->user()->canApproveOperationally() || $request->user()->isManagement(), 403);

        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);

        $requests = SiteRequest::with('site', 'requester', 'reviewer')
            ->whereIn('status', ['approved', 'rejected'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->latest('reviewed_at')
            ->limit(50)
            ->get()
            ->map(static fn (SiteRequest $item): array => [
                'type' => 'Site Request',
                'code' => $item->code,
                'title' => $item->title,
                'site' => $item->site?->name,
                'status' => $item->status,
                'submitted_by' => $item->requester?->name,
                'reviewed_by' => $item->reviewer?->name,
                'reviewed_at' => $item->reviewed_at,
                'remarks' => $item->review_remarks,
                'url' => route('requests.show', $item->id),
            ]);

        $demands = Demand::with('site', 'creator', 'approver')
            ->whereIn('status', ['approved', 'rejected', 'closed'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->latest('approved_at')
            ->limit(50)
            ->get()
            ->map(static fn (Demand $item): array => [
                'type' => 'Demand',
                'code' => $item->code,
                'title' => $item->description ?: 'Demand '.$item->code,
                'site' => $item->site?->name,
                'status' => $item->status,
                'submitted_by' => $item->creator?->name,
                'reviewed_by' => $item->approver?->name,
                'reviewed_at' => $item->approved_at,
                'remarks' => null,
                'url' => route('demands.show', $item->id),
            ]);

        $utilizations = Utilization::with('site', 'user', 'approver')
            ->whereIn('status', ['approved', 'rejected', 'closed'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->latest('approved_at')
            ->limit(50)
            ->get()
            ->map(static fn (Utilization $item): array => [
                'type' => 'Utilization',
                'code' => $item->code,
                'title' => $item->description ?: 'Utilization '.$item->code,
                'site' => $item->site?->name,
                'status' => $item->status,
                'submitted_by' => $item->user?->name,
                'reviewed_by' => $item->approver?->name,
                'reviewed_at' => $item->approved_at,
                'remarks' => null,
                'url' => route('utilizations.show', $item->id),
            ]);

        $entries = $requests->concat($demands)->concat($utilizations)
            ->sortByDesc('reviewed_at')
            ->values();

        return view('approvals.history', [
            'entries' => $entries,
        ]);
    }
}
