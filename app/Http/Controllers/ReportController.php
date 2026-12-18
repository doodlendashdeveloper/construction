<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteStage;
use App\Support\OperationalCharts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /**
     * Render operational reports & charts.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $filters = $validator->validated();
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);

        try {
            $delayed = PhaseTimeline::with('site')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->when($filters['site_id'] ?? null, fn ($q, $siteId) => $q->where('site_id', $siteId))
                ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('approved_end_date', '>=', $from))
                ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('approved_start_date', '<=', $to))
                ->where(function ($q): void {
                    $q->whereColumn('forecast_end_date', '>', 'approved_end_date')
                        ->orWhereColumn('actual_end_date', '>', 'approved_end_date');
                })
                ->latest('approved_start_date')
                ->get();

            return view('reports.index', [
                'sites' => $user->seesAllSites()
                    ? Site::orderBy('name')->get()
                    : $user->visibleSites(),
                'charts' => OperationalCharts::all($siteIds),
                'delayedPhases' => $delayed,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Render stage progress report with duration tracking.
     */
    public function progress(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'status' => ['nullable', 'string', 'in:on-track,delayed,completed'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $filters = $validator->validated();
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);

        try {
            $sites = Site::with(['project', 'stages'])
                ->when($siteIds !== null, fn ($q) => $q->whereIn('sites.id', $siteIds))
                ->when($filters['site_id'] ?? null, fn ($q, $siteId) => $q->where('sites.id', $siteId))
                ->orderBy('name')
                ->get();

            $sites->each->ensureStages();
            $sites->load('stages');

            $siteData = $sites->map(function (Site $site) use ($filters): ?array {
                $stages = $site->activeStages();

                // Calculate site-level aggregates
                $totalStages = $stages->count();
                $completedStages = $stages->where('status', 'completed')->count();
                $inProgressStages = $stages->whereIn('status', ['in_progress', 'under_review', 'approved'])->count();
                $overdueStages = $stages->filter(fn (SiteStage $s): bool => $s->is_overdue)->count();
                $totalDelayDays = $stages->sum(fn (SiteStage $s): int => $s->delay_days);
                $avgProgress = $stages->avg('progress') ?? 0;

                // Determine site status
                $siteStatus = 'on-track';
                if ($completedStages === $totalStages && $totalStages > 0) {
                    $siteStatus = 'completed';
                } elseif ($overdueStages > 0) {
                    $siteStatus = 'delayed';
                }

                // Apply status filter
                if (isset($filters['status']) && $siteStatus !== $filters['status']) {
                    return null;
                }

                return [
                    'site_id' => $site->id,
                    'site_code' => $site->code,
                    'site_name' => $site->name,
                    'project_name' => $site->project?->name,
                    'project_code' => $site->project?->code,
                    'status' => $siteStatus,
                    'overall_progress' => round($avgProgress),
                    'total_stages' => $totalStages,
                    'completed_stages' => $completedStages,
                    'in_progress_stages' => $inProgressStages,
                    'overdue_stages' => $overdueStages,
                    'total_delay_days' => $totalDelayDays,
                    'stages' => $stages->map(fn (SiteStage $stage): array => [
                        'id' => $stage->id,
                        'label' => $stage->label,
                        'phase' => $stage->phase_key ? (SiteStage::phaseForStage($stage->stage)['label'] ?? $stage->phase_key) : null,
                        'status' => $stage->status,
                        'progress' => $stage->progress,
                        'planned_duration_days' => $stage->planned_duration_days,
                        'started_at' => $stage->started_at?->toDateString(),
                        'planned_end_date' => $stage->planned_end_date?->toDateString(),
                        'completed_at' => $stage->completed_at?->toDateString(),
                        'is_overdue' => $stage->is_overdue,
                        'delay_days' => $stage->delay_days,
                        'delay_reason' => $stage->delay_reason,
                        'delay_acknowledged_at' => $stage->delay_acknowledged_at?->toDateTimeString(),
                    ])->all(),
                ];
            })->filter()->values();

            // Summary stats
            $summary = [
                'total_sites' => $siteData->count(),
                'on_track' => $siteData->where('status', 'on-track')->count(),
                'delayed' => $siteData->where('status', 'delayed')->count(),
                'completed' => $siteData->where('status', 'completed')->count(),
                'total_delay_days' => $siteData->sum('total_delay_days'),
            ];

            return view('reports.progress', [
                'sites' => $user->seesAllSites()
                    ? Site::orderBy('name')->get()
                    : $user->visibleSites(),
                'siteData' => $siteData,
                'summary' => $summary,
                'filters' => $filters,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
