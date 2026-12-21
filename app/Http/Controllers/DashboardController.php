<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\Demand;
use App\Models\PhaseTimeline;
use App\Models\Project;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\SiteStage;
use App\Models\User;
use App\Models\Utilization;
use App\Support\DashboardStats;
use App\Support\OperationalCharts;
use App\Support\StageDelayAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Render the role-scoped operations dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $seesAll = $user->seesAllSites();
        $siteIds = $seesAll ? null : $user->visibleSites()->modelKeys();
        $projectIds = $seesAll ? null : $user->visibleProjectIds();

        $pendingRequests = SiteRequest::with('site', 'requester')
            ->where('status', 'pending')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->latest('submitted_at')
            ->get();

        $stats = DashboardStats::all($siteIds, $projectIds);
        $stats['pending_utilizations'] = Utilization::where('status', 'pending')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->count();

        $adminStats = null;
        if ($user->isAdministrator()) {
            $adminStats = [
                'total' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
                'by_role' => User::selectRaw('role, COUNT(*) as total')->groupBy('role')->orderBy('role')->pluck('total', 'role'),
            ];
        }

        $roleFocus = null;
        if ($user->isProjectDirector()) {
            $roleFocus = [
                'kind' => 'director',
                'projects' => $user->visibleProjects()->count(),
                'pending_design_reviews' => SiteStage::whereIn('stage', ['asbuilt', '2d_design', '3d_design'])
                    ->where('status', 'under_review')->count(),
                'pending_boq' => SiteStage::where('stage', 'boq')
                    ->whereIn('status', ['in_progress', 'under_review'])->count(),
            ];
        } elseif ($user->isHod()) {
            $roleFocus = [
                'kind' => 'hod',
                'pending_boq_reviews' => SiteStage::where('stage', 'boq')
                    ->where('status', 'under_review')->count(),
            ];
        } elseif ($user->isProjectManager()) {
            $roleFocus = [
                'kind' => 'pm',
                'projects' => $user->visibleProjects(['sites'])->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'code' => $p->code,
                    'sites_count' => $p->sites->count(),
                ])->values()->all(),
                'pending_requests' => SiteRequest::where('status', 'pending')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->count(),
                'pending_demands' => Demand::where('status', 'pending')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->count(),
                'pending_utilizations' => Utilization::where('status', 'pending')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->count(),
                'pending_logs' => DailyLog::where('status', 'submitted')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->count(),
            ];
        } elseif ($user->isSiteManager()) {
            $mySiteIds = $siteIds ?? [];
            $roleFocus = [
                'kind' => 'sm',
                'my_sites' => count($mySiteIds),
                'my_pending_demands' => Demand::where('status', 'pending')
                    ->where('created_by_user_id', $user->id)->count(),
                'my_pending_utils' => Utilization::where('status', 'pending')
                    ->where('user_id', $user->id)->count(),
                'my_pending_requests' => SiteRequest::where('status', 'pending')
                    ->where('requested_by_user_id', $user->id)->count(),
                'my_approved_demands' => Demand::where('status', 'approved')
                    ->where('created_by_user_id', $user->id)->count(),
                'my_logs' => DailyLog::where('user_id', $user->id)->count(),
            ];
        }

        return view('dashboard.index', [
            'stats' => $stats,
            'charts' => OperationalCharts::all($siteIds),
            'recentProjects' => Project::withCount('sites')->withAvg('sites', 'progress')
                ->when($projectIds !== null, fn ($q) => $q->whereIn('id', $projectIds))
                ->latest()->limit(5)->get(),
            'siteSummaries' => Site::with('project', 'stages')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('sites.id', $siteIds))
                ->orderByDesc('progress')->limit(10)->get(),
            'milestones' => PhaseTimeline::with('site')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('approved_start_date')->limit(6)->get(),
            'recentLogs' => DailyLog::with('site', 'user', 'attachments')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('report_date')->latest('id')->limit(5)->get(),
            'pendingRequests' => $pendingRequests,
            'pendingRequestsBadge' => $pendingRequests->count(),
            'smDemands' => $user->isSiteManager()
                ? Demand::with('site')->whereIn('site_id', $siteIds ?? [0])
                    ->latest()->limit(5)->get()
                : collect(),
            'smUtils' => $user->isSiteManager()
                ? Utilization::with('site')->whereIn('site_id', $siteIds ?? [0])
                    ->latest()->limit(5)->get()
                : collect(),
            'smRequests' => $user->isSiteManager()
                ? SiteRequest::with('site')->whereIn('site_id', $siteIds ?? [0])
                    ->latest()->limit(5)->get()
                : collect(),
            'dashboardRole' => $user->role,
            'canApprove' => $user->canApproveOperationally(),
            'canSubmitLogs' => $user->canSubmitDailyLogs(),
            'canSubmitOperational' => $user->canSubmitOperational(),
            'adminStats' => $adminStats,
            'roleFocus' => $roleFocus,
            'delayAlerts' => StageDelayAlert::forUser($user),
        ]);
    }
}
