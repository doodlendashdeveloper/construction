<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\Demand;
use App\Models\Project;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\User;
use App\Models\Utilization;
use App\Support\ModuleAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Global topbar search across sites, projects, demands, utilizations,
 * site requests, and daily logs — scoped to the user's visible sites.
 */
class SearchController extends Controller
{
    private const PER_GROUP = 6;

    /**
     * Render grouped search results for the given query.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));

        $results = [];

        if ($query !== '') {
            $results = [
                'sites' => ModuleAccess::userCanAccess($user, 'sites.') ? $this->searchSites($user, $query) : collect(),
                'projects' => ModuleAccess::userCanAccess($user, 'projects.') ? $this->searchProjects($user, $query) : collect(),
                'demands' => ModuleAccess::userCanAccess($user, 'demands.') ? $this->searchDemands($user, $query) : collect(),
                'utilizations' => ModuleAccess::userCanAccess($user, 'utilizations.') ? $this->searchUtilizations($user, $query) : collect(),
                'requests' => ModuleAccess::userCanAccess($user, 'requests.') ? $this->searchRequests($user, $query) : collect(),
                'logs' => ModuleAccess::userCanAccess($user, 'daily-logs.') ? $this->searchLogs($user, $query) : collect(),
            ];
        }

        return view('search.index', [
            'query' => $query,
            'results' => $results,
            'total' => collect($results)->sum->count(),
        ]);
    }

    /**
     * @return Collection<int, Site>
     */
    private function searchSites(User $user, string $query)
    {
        return Site::with('project')
            ->whereIn('sites.id', $user->visibleSites()->modelKeys() ?: [0])
            ->where(fn (Builder $q) => $q
                ->where('sites.name', 'like', '%'.$query.'%')
                ->orWhere('sites.code', 'like', '%'.$query.'%')
                ->orWhere('sites.city', 'like', '%'.$query.'%')
                ->orWhere('sites.location', 'like', '%'.$query.'%'))
            ->orderBy('sites.name')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * @return Collection<int, Project>
     */
    private function searchProjects(User $user, string $query)
    {
        return Project::query()
            ->whereIn('projects.id', $user->visibleProjectIds() ?: [0])
            ->where(fn (Builder $q) => $q
                ->where('projects.name', 'like', '%'.$query.'%')
                ->orWhere('projects.code', 'like', '%'.$query.'%')
                ->orWhere('projects.client', 'like', '%'.$query.'%'))
            ->orderBy('projects.name')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * @return Collection<int, Demand>
     */
    private function searchDemands(User $user, string $query)
    {
        return Demand::with('site')
            ->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0])
            ->where(fn (Builder $q) => $q
                ->where('demands.code', 'like', '%'.$query.'%')
                ->orWhere('demands.description', 'like', '%'.$query.'%')
                ->orWhereHas('site', fn (Builder $s) => $s->where('sites.name', 'like', '%'.$query.'%')))
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * @return Collection<int, Utilization>
     */
    private function searchUtilizations(User $user, string $query)
    {
        return Utilization::with('site')
            ->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0])
            ->where(fn (Builder $q) => $q
                ->where('utilizations.code', 'like', '%'.$query.'%')
                ->orWhere('utilizations.description', 'like', '%'.$query.'%'))
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * @return Collection<int, SiteRequest>
     */
    private function searchRequests(User $user, string $query)
    {
        return SiteRequest::with('site')
            ->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0])
            ->where(fn (Builder $q) => $q
                ->where('site_requests.code', 'like', '%'.$query.'%')
                ->orWhere('site_requests.title', 'like', '%'.$query.'%')
                ->orWhere('site_requests.category', 'like', '%'.$query.'%'))
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * @return Collection<int, DailyLog>
     */
    private function searchLogs(User $user, string $query)
    {
        return DailyLog::with('site')
            ->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0])
            ->where(fn (Builder $q) => $q
                ->where('daily_logs.title', 'like', '%'.$query.'%')
                ->orWhere('daily_logs.work_summary', 'like', '%'.$query.'%'))
            ->latest('report_date')
            ->limit(self::PER_GROUP)
            ->get();
    }
}
