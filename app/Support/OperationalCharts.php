<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\Utilization;
use App\Models\UtilizationItem;
use Illuminate\Support\Carbon;

/**
 * Chart.js payload builders for the dashboard and operational reports.
 */
class OperationalCharts
{
    /**
     * @param  array<int, int>|null  $siteIds  null = org-wide
     * @return array<string, array<string, mixed>>
     */
    public static function all(?array $siteIds = null): array
    {
        return [
            'monthly_trend' => self::monthlyTrend($siteIds),
            'stage_distribution' => self::stageDistribution($siteIds),
            'site_comparison' => self::siteComparison($siteIds),
            'head_breakdown' => self::headBreakdown($siteIds),
        ];
    }

    /**
     * @param  array<int, int>|null  $siteIds
     * @return array<string, mixed>
     */
    public static function monthlyTrend(?array $siteIds = null): array
    {
        $months = collect(range(5, 0))->map(fn (int $i): Carbon => now()->subMonths($i)->startOfMonth());

        $demandTotals = Demand::where('status', 'approved')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->where('date', '>=', $months->first())
            ->get(['date', 'amount'])
            ->groupBy(fn (Demand $d): string => Carbon::parse($d->date)->format('Y-m'))
            ->map(fn ($rows): float => (float) $rows->sum('amount'));

        $utilizationTotals = Utilization::where('status', 'approved')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->where('date', '>=', $months->first())
            ->get(['date', 'total_amount'])
            ->groupBy(fn (Utilization $u): string => Carbon::parse($u->date)->format('Y-m'))
            ->map(fn ($rows): float => (float) $rows->sum('total_amount'));

        return [
            'labels' => $months->map(fn (Carbon $m): string => $m->format('M'))->all(),
            'datasets' => [
                [
                    'label' => 'Approved Demands (M PKR)',
                    'data' => $months->map(fn (Carbon $m): float => round(($demandTotals[$m->format('Y-m')] ?? 0) / 1000000, 1))->all(),
                    'backgroundColor' => '#06b6d4',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Verified Utilization (M PKR)',
                    'data' => $months->map(fn (Carbon $m): float => round(($utilizationTotals[$m->format('Y-m')] ?? 0) / 1000000, 1))->all(),
                    'backgroundColor' => '#4f46e5',
                    'borderRadius' => 6,
                ],
            ],
        ];
    }

    /**
     * @param  array<int, int>|null  $siteIds
     * @return array<string, mixed>
     */
    public static function stageDistribution(?array $siteIds = null): array
    {
        $palette = [
            '#06b6d4', '#8b5cf6', '#f59e0b', '#78716c', '#eab308',
            '#a8a29e', '#84cc16', '#ec4899', '#0ea5e9', '#6366f1',
            '#10b981', '#cbd5e1', '#94a3b8',
        ];

        $counts = [];
        Site::with('stages')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('sites.id', $siteIds))
            ->get()->each(function (Site $site) use (&$counts): void {
                $label = $site->current_stage_label;
                $counts[$label] = ($counts[$label] ?? 0) + 1;
            });

        // Order follows the configured lifecycle stages, then fallbacks.
        $order = array_merge(
            array_column(SiteStage::configuredStages(), 'label'),
            ['Completed', 'Not Started'],
        );

        $labels = array_values(array_intersect($order, array_keys($counts)));
        // Append any labels outside the configured set (e.g. orphan stages).
        foreach (array_keys($counts) as $label) {
            if (! in_array($label, $labels, true)) {
                $labels[] = $label;
            }
        }

        $values = array_map(fn (string $label): int => $counts[$label] ?? 0, $labels);
        $colors = $labels === [] ? [] : array_map(
            fn (string $label): string => $palette[array_search($label, $labels, true) % count($palette)],
            $labels,
        );

        return [
            'labels' => $labels,
            'values' => $values,
            'colors' => $colors,
        ];
    }

    /**
     * @param  array<int, int>|null  $siteIds
     * @return array<string, mixed>
     */
    public static function siteComparison(?array $siteIds = null): array
    {
        $sites = Site::with('timelines')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('sites.id', $siteIds))
            ->orderByDesc('progress')->limit(6)->get();

        return [
            'labels' => $sites->pluck('name')->all(),
            'datasets' => [
                [
                    'label' => 'Approved Plan %',
                    'data' => $sites->map(fn (Site $site): int => self::approvedPlanPercent($site))->all(),
                    'backgroundColor' => '#cbd5e1',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Actual Progress %',
                    'data' => $sites->map(fn (Site $site): int => (int) $site->progress)->all(),
                    'backgroundColor' => '#4f46e5',
                    'borderRadius' => 6,
                ],
            ],
        ];
    }

    private static function approvedPlanPercent(Site $site): int
    {
        $timelines = $site->timelines;

        if ($timelines->isEmpty()) {
            return (int) $site->progress;
        }

        $percents = $timelines
            ->filter(fn (PhaseTimeline $phase): bool => $phase->approved_start_date !== null && $phase->approved_end_date !== null)
            ->map(function (PhaseTimeline $phase): float {
                $start = Carbon::parse($phase->approved_start_date);
                $end = Carbon::parse($phase->approved_end_date);
                $duration = max(1, $start->diffInDays($end));

                if ($end->isPast()) {
                    return 100.0;
                }

                $elapsed = max(0, min($duration, $start->diffInDays(now())));

                return ($elapsed / $duration) * 100;
            });

        if ($percents->isEmpty()) {
            return (int) $site->progress;
        }

        return (int) round($percents->avg());
    }

    /**
     * @param  array<int, int>|null  $siteIds
     * @return array<string, mixed>
     */
    public static function headBreakdown(?array $siteIds = null): array
    {
        $palette = ['#4f46e5', '#06b6d4', '#a855f7', '#14b8a6', '#f59e0b', '#f97373'];

        $rows = UtilizationItem::query()
            ->join('utilizations', 'utilization_items.utilization_id', '=', 'utilizations.id')
            ->where('utilizations.status', 'approved')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('utilizations.site_id', $siteIds))
            ->groupBy('utilization_items.head')
            ->selectRaw('utilization_items.head, SUM(utilization_items.amount) as total')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $grand = max(1.0, (float) $rows->sum('total'));

        return [
            'labels' => $rows->pluck('head')->all(),
            'values' => $rows->map(fn ($row): int => (int) round(((float) $row->total / $grand) * 100))->all(),
            'colors' => array_slice($palette, 0, $rows->count()),
        ];
    }
}
