<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\PhaseTimeline;
use App\Models\Project;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\SiteStage;
use App\Models\Utilization;

/**
 * KPI summary metrics for the executive dashboard.
 */
class DashboardStats
{
    /**
     * @param  array<int, int>|null  $siteIds  null = org-wide site scope
     * @param  array<int, int>|null  $projectIds  null = org-wide project scope
     * @return array<string, mixed>
     */
    public static function all(?array $siteIds = null, ?array $projectIds = null): array
    {
        $approvedDemandTotal = (float) Demand::whereIn('status', ['approved', 'closed'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->sum('approved_amount');
        $fallbackDemandTotal = (float) Demand::whereIn('status', ['approved', 'closed'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->whereNull('approved_amount')->sum('amount');
        $demandBase = $approvedDemandTotal + $fallbackDemandTotal;

        $utilizedTotal = (float) Utilization::where('status', 'approved')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->sum('total_amount');

        $delayedPhases = PhaseTimeline::where(function ($q): void {
            $q->whereColumn('forecast_end_date', '>', 'approved_end_date')
                ->orWhereColumn('actual_end_date', '>', 'approved_end_date');
        })->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds));

        $stageQuery = SiteStage::when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds));

        return [
            'total_projects' => Project::when($projectIds !== null, fn ($q) => $q->whereIn('id', $projectIds))->count(),
            'total_sites' => Site::when($siteIds !== null, fn ($q) => $q->whereIn('id', $siteIds))->count(),
            'active_sites' => Site::where('status', 'active')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('id', $siteIds))->count(),
            'avg_completion' => (int) round((float) Site::when($siteIds !== null, fn ($q) => $q->whereIn('id', $siteIds))->avg('progress')),
            'delayed_phases' => $delayedPhases->count(),
            'pending_requests' => SiteRequest::where('status', 'pending')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))->count(),
            'budget_formatted' => 'PKR '.number_format((float) Project::when($projectIds !== null, fn ($q) => $q->whereIn('id', $projectIds))->sum('budget')),
            'expense_formatted' => 'PKR '.number_format((float) Project::when($projectIds !== null, fn ($q) => $q->whereIn('id', $projectIds))->sum('expenses')),
            'demands_total_formatted' => 'PKR '.number_format($demandBase),
            'demands_count' => Demand::when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))->count(),
            'pending_demands' => Demand::where('status', 'pending')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))->count(),
            'utilizations_total_formatted' => 'PKR '.number_format($utilizedTotal),
            'utilization_rate' => $demandBase > 0 ? round(($utilizedTotal / $demandBase) * 100, 1) : 0,
            'pending_stages' => (clone $stageQuery)->whereIn('status', ['not_started', 'in_progress', 'under_review'])->count(),
            'completed_stages' => (clone $stageQuery)->whereIn('status', ['completed', 'approved'])->count(),
        ];
    }
}
