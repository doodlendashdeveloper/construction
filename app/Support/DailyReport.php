<?php

namespace App\Support;

use App\Models\DailyLog;
use App\Models\Demand;
use App\Models\MediaAttachment;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\StageHistory;
use App\Models\User;
use App\Models\Utilization;
use App\Models\UtilizationItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Aggregates a consolidated end-of-day construction report for a single
 * calendar date across every site the user is authorized to see.
 *
 * All queries are scoped to the user's visible sites and grouped by
 * project so both the HTML dashboard and the PDF share one data set.
 */
class DailyReport
{
    /** Photos embedded per site in the PDF detailed sections. */
    private const PDF_PHOTOS_PER_SITE = 8;

    /**
     * Build the full report payload.
     *
     * @return array<string, mixed>
     */
    public static function build(User $user, Carbon $date, ?int $projectId = null, ?int $siteId = null, ?string $status = null): array
    {
        $sites = self::sites($user, $projectId, $siteId);
        $siteIds = $sites->modelKeys();

        $logs = self::dailyLogs($date, $siteIds);
        $logCounts = self::dailyLogCounts($date, $siteIds);
        $histories = self::stageHistories($date, $siteIds);
        $requests = self::requests($date, $siteIds);
        $demands = self::demands($date, $siteIds);
        $utilizations = self::utilizations($date, $siteIds);
        $utilizationItems = self::utilizationItems($date, $siteIds);
        $photos = self::photos($date, $siteIds);

        $siteRows = self::siteRows($sites, $logs, $logCounts, $histories, $requests, $demands, $utilizations, $photos, $status);

        // When a report-status filter is applied the whole report narrows
        // to the matching sites so summaries stay consistent.
        $reportSites = $siteRows->pluck('site')->unique('id')->values();
        $projects = self::projectSummaries($reportSites, $siteRows);
        $summary = self::executiveSummary($reportSites, $siteRows, $histories, $requests, $demands, $utilizations);

        return [
            'date' => $date->copy()->startOfDay(),
            'generatedAt' => now(),
            'preparedBy' => $user->name,
            'company' => (string) (Setting::get('general.company_name') ?: 'Construction'),
            'scope' => $projectId ? ($sites->first()?->project?->name ?? 'Selected Project') : 'All Projects',
            'reference' => self::reference($date, $projectId, $siteId),
            'summary' => $summary,
            'projects' => $projects,
            'siteRows' => $siteRows,
            'stageActivity' => self::stageActivity($histories),
            'requests' => $requests->values(),
            'demands' => $demands->values(),
            'utilizations' => $utilizations->values(),
            'utilizationItems' => $utilizationItems->values(),
            'attention' => self::attentionItems($siteRows, $requests, $demands, $histories),
            'missing' => $siteRows->where('report_status', 'missing')->values(),
            'nextPlans' => self::nextPlans($reportSites),
        ];
    }

    /**
     * Eligible sites for the report: every site the user may see,
     * optionally narrowed to one project and/or one site.
     *
     * @return Collection<int, Site>
     */
    private static function sites(User $user, ?int $projectId, ?int $siteId): Collection
    {
        $sites = $user->visibleSites(['project', 'manager', 'stages']);

        return $sites
            ->when($projectId, fn (Collection $c) => $c->where('project_id', $projectId))
            ->when($siteId, fn (Collection $c) => $c->where('id', $siteId))
            ->values();
    }

    /**
     * Latest daily log per site for the reporting date.
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, DailyLog>
     */
    private static function dailyLogs(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return DailyLog::with(['user', 'attachments'])
            ->whereIn('site_id', $siteIds)
            ->whereDate('report_date', $date->toDateString())
            ->orderByDesc('id')
            ->get()
            ->unique('site_id')
            ->keyBy('site_id');
    }

    /**
     * Number of daily logs per site for the reporting date (a site may
     * legitimately have more than one submission).
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, int>
     */
    private static function dailyLogCounts(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return DailyLog::whereIn('site_id', $siteIds)
            ->whereDate('report_date', $date->toDateString())
            ->selectRaw('site_id, COUNT(*) as aggregate')
            ->groupBy('site_id')
            ->pluck('aggregate', 'site_id');
    }

    /**
     * Stage transitions recorded on the reporting date.
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, StageHistory>
     */
    private static function stageHistories(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return StageHistory::with('site')
            ->whereIn('site_id', $siteIds)
            ->whereDate('created_at', $date->toDateString())
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Site requests created on the reporting date.
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, SiteRequest>
     */
    private static function requests(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return SiteRequest::with(['site.project', 'requester'])
            ->whereIn('site_id', $siteIds)
            ->whereDate('created_at', $date->toDateString())
            ->latest('id')
            ->get();
    }

    /**
     * Demands dated on the reporting date.
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, Demand>
     */
    private static function demands(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return Demand::with(['site.project', 'creator'])
            ->whereIn('site_id', $siteIds)
            ->whereDate('date', $date->toDateString())
            ->latest('id')
            ->get();
    }

    /**
     * Utilization records dated on the reporting date.
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, Utilization>
     */
    private static function utilizations(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return Utilization::with(['site.project', 'user', 'demand'])
            ->whereIn('site_id', $siteIds)
            ->whereDate('date', $date->toDateString())
            ->latest('id')
            ->get();
    }

    /**
     * Line items of utilization records dated on the reporting date.
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, UtilizationItem>
     */
    private static function utilizationItems(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return UtilizationItem::with(['utilization.site', 'utilization.user'])
            ->whereHas('utilization', fn ($q) => $q->whereIn('site_id', $siteIds))
            ->whereDate('date', $date->toDateString())
            ->latest('id')
            ->get();
    }

    /**
     * Photo metadata for the reporting date (data column excluded — it is
     * only fetched for the capped PDF gallery set).
     *
     * @param  array<int, int>  $siteIds
     * @return Collection<int, MediaAttachment>
     */
    private static function photos(Carbon $date, array $siteIds): Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return MediaAttachment::whereIn('site_id', $siteIds)
            ->where('media_type', 'photo')
            ->whereDate('created_at', $date->toDateString())
            ->orderBy('created_at')
            ->get(['id', 'site_id', 'daily_log_id', 'site_stage_id', 'filename', 'mime_type', 'size_bytes', 'created_at']);
    }

    /**
     * Per-site report rows. A site with no daily log is still a row —
     * flagged as missing, never treated as zero work.
     *
     * @param  Collection<int, Site>  $sites
     * @param  Collection<int, DailyLog>  $logs
     * @param  Collection<int, int>  $logCounts
     * @param  Collection<int, StageHistory>  $histories
     * @param  Collection<int, SiteRequest>  $requests
     * @param  Collection<int, Demand>  $demands
     * @param  Collection<int, Utilization>  $utilizations
     * @param  Collection<int, MediaAttachment>  $photos
     * @return Collection<int, array<string, mixed>>
     */
    private static function siteRows(
        Collection $sites,
        Collection $logs,
        Collection $logCounts,
        Collection $histories,
        Collection $requests,
        Collection $demands,
        Collection $utilizations,
        Collection $photos,
        ?string $status,
    ): Collection {
        $historiesBySite = $histories->groupBy('site_id');
        $requestsBySite = $requests->groupBy('site_id');
        $demandsBySite = $demands->groupBy('site_id');
        $utilizationsBySite = $utilizations->groupBy('site_id');
        $photosBySite = $photos->groupBy('site_id');

        $rows = $sites->map(function (Site $site) use ($logs, $logCounts, $historiesBySite, $requestsBySite, $demandsBySite, $utilizationsBySite, $photosBySite): array {
            $log = $logs->get($site->id);
            $siteHistories = $historiesBySite->get($site->id, collect());
            $sitePhotos = $photosBySite->get($site->id, collect());

            $reportStatus = match (true) {
                $log === null => 'missing',
                $log->status === 'verified' => 'verified',
                $log->status === 'submitted' => 'submitted',
                $log->status === 'returned' => 'returned',
                default => 'draft',
            };

            return [
                'site' => $site,
                'project' => $site->project,
                'manager' => $site->manager?->name ?? $site->manager_name,
                'log' => $log,
                'report_status' => $reportStatus,
                'work_summary' => $log?->work_summary,
                'worker_count' => $log?->worker_count,
                'supervisor' => $log?->supervisor_name ?: ($log?->user?->name),
                'log_count' => (int) ($logCounts->get($site->id) ?? 0),
                'stage_changes' => self::stageChanges($siteHistories),
                'photo_count' => $sitePhotos->count(),
                'photos' => $sitePhotos->values(),
                'request_count' => ($requestsBySite->get($site->id) ?? collect())->count(),
                'demand_count' => ($demandsBySite->get($site->id) ?? collect())->count(),
                'utilization_count' => ($utilizationsBySite->get($site->id) ?? collect())->count(),
                'site_progress' => (int) $site->progress,
                'site_status' => $site->status,
                'delay_flags' => $siteHistories->where('is_delay_alert', true)->count()
                    + $site->stages->whereNotNull('delay_reason')->count(),
            ];
        });

        return $rows
            ->when($status, fn (Collection $c) => $c->where('report_status', $status))
            ->values();
    }

    /**
     * Collapse a site's stage histories into one change row per stage —
     * earliest "from" progress to latest "to" progress for the day.
     *
     * @param  Collection<int, StageHistory>  $histories
     * @return Collection<int, array<string, mixed>>
     */
    private static function stageChanges(Collection $histories): Collection
    {
        return $histories
            ->groupBy(fn (StageHistory $h): string => $h->site_stage_id ?: $h->stage_label)
            ->map(function (Collection $group): array {
                $first = $group->first();
                $last = $group->last();

                return [
                    'stage' => $first->stage_label,
                    'from' => $first->from_progress,
                    'to' => $last->to_progress,
                    'delta' => ($last->to_progress ?? 0) - ($first->from_progress ?? 0),
                    'remarks' => $group->pluck('remarks')->filter()->implode('; ') ?: null,
                    'delayed' => $group->contains(fn (StageHistory $h): bool => (bool) $h->is_delay_alert),
                ];
            })
            ->values();
    }

    /**
     * Project-level rollup rows for the overview section.
     *
     * @param  Collection<int, Site>  $sites
     * @param  Collection<int, array<string, mixed>>  $siteRows
     * @return Collection<int, array<string, mixed>>
     */
    private static function projectSummaries(Collection $sites, Collection $siteRows): Collection
    {
        $rowsByProject = $siteRows->groupBy(fn (array $r): int => $r['site']->project_id ?? 0);

        return $sites->groupBy('project_id')
            ->map(function (Collection $projectSites, $projectId) use ($rowsByProject): array {
                $project = $projectSites->first()->project;
                $rows = $rowsByProject->get($projectId, collect());
                $total = $projectSites->count();
                $received = $rows->where('report_status', '!=', 'missing')->count();

                return [
                    'project' => $project,
                    'total_sites' => $total,
                    'reports_received' => $received,
                    'missing' => $total - $received,
                    'coverage' => $total > 0 ? round(($received / $total) * 100) : 0,
                    'workforce' => (int) $rows->sum('worker_count'),
                    'avg_progress' => (int) round((float) $projectSites->avg('progress')),
                    'delayed_sites' => $rows->where('delay_flags', '>', 0)->count(),
                ];
            })
            ->sortBy(fn (array $p) => $p['project']?->name ?? '')
            ->values();
    }

    /**
     * KPI block for the executive summary section.
     *
     * @param  Collection<int, Site>  $sites
     * @param  Collection<int, array<string, mixed>>  $siteRows
     * @param  Collection<int, StageHistory>  $histories
     * @param  Collection<int, SiteRequest>  $requests
     * @param  Collection<int, Demand>  $demands
     * @param  Collection<int, Utilization>  $utilizations
     * @return array<string, mixed>
     */
    private static function executiveSummary(
        Collection $sites,
        Collection $siteRows,
        Collection $histories,
        Collection $requests,
        Collection $demands,
        Collection $utilizations,
    ): array {
        $total = $sites->count();
        $received = $siteRows->where('report_status', '!=', 'missing')->count();

        return [
            'projects' => $sites->pluck('project_id')->unique()->count(),
            'sites' => $total,
            'received' => $received,
            'verified' => $siteRows->where('report_status', 'verified')->count(),
            'pending_verification' => $siteRows->where('report_status', 'submitted')->count(),
            'returned' => $siteRows->where('report_status', 'returned')->count(),
            'draft' => $siteRows->where('report_status', 'draft')->count(),
            'missing' => $total - $received,
            'coverage' => $total > 0 ? round(($received / $total) * 100) : 0,
            'workforce' => (int) $siteRows->sum('worker_count'),
            'stage_activities' => $histories->count(),
            'requests' => $requests->count(),
            'demands' => $demands->count(),
            'utilizations' => $utilizations->count(),
        ];
    }

    /**
     * Consolidated stage activity: how many sites moved each stage and
     * the net progress delta recorded that day.
     *
     * @param  Collection<int, StageHistory>  $histories
     * @return Collection<int, array<string, mixed>>
     */
    private static function stageActivity(Collection $histories): Collection
    {
        return $histories
            ->groupBy('stage_label')
            ->map(function (Collection $group, string $stage): array {
                $firsts = $group->groupBy('site_id')->map->first();
                $lasts = $group->groupBy('site_id')->map->last();

                return [
                    'stage' => $stage,
                    'sites' => $group->pluck('site_id')->unique()->count(),
                    'from' => (int) $firsts->avg('from_progress'),
                    'to' => (int) $lasts->avg('to_progress'),
                    'delayed' => $group->where('is_delay_alert', true)->count(),
                ];
            })
            ->sortByDesc('sites')
            ->values();
    }

    /**
     * Management-attention items, highest priority first.
     *
     * @param  Collection<int, array<string, mixed>>  $siteRows
     * @param  Collection<int, SiteRequest>  $requests
     * @param  Collection<int, Demand>  $demands
     * @param  Collection<int, StageHistory>  $histories
     * @return Collection<int, array{severity: string, label: string, detail: string}>
     */
    private static function attentionItems(Collection $siteRows, Collection $requests, Collection $demands, Collection $histories): Collection
    {
        $items = collect();

        foreach ($siteRows->where('report_status', 'missing') as $row) {
            $items->push([
                'severity' => 'high',
                'label' => 'Missing daily report',
                'detail' => "{$row['site']->name} ({$row['site']->project?->name}) — no report submitted for this date.",
            ]);
        }

        foreach ($siteRows->where('report_status', 'returned') as $row) {
            $items->push([
                'severity' => 'medium',
                'label' => 'Report returned for correction',
                'detail' => "{$row['site']->name} — {$row['log']?->review_remarks}",
            ]);
        }

        foreach ($requests->where('priority', 'high')->merge($requests->where('priority', 'urgent')) as $request) {
            $items->push([
                'severity' => 'high',
                'label' => 'Priority site request',
                'detail' => "{$request->site?->name}: {$request->title} ({$request->category}) — {$request->status}.",
            ]);
        }

        foreach ($requests->where('status', 'pending') as $request) {
            $items->push([
                'severity' => 'medium',
                'label' => 'Pending site request',
                'detail' => "{$request->site?->name}: {$request->title} awaiting review.",
            ]);
        }

        foreach ($demands->where('status', 'pending') as $demand) {
            $items->push([
                'severity' => 'medium',
                'label' => 'Pending demand',
                'detail' => "{$demand->site?->name}: demand {$demand->code} awaiting approval.",
            ]);
        }

        foreach ($histories->where('is_delay_alert', true) as $history) {
            $items->push([
                'severity' => 'high',
                'label' => 'Delay alert',
                'detail' => "{$history->site?->name}: {$history->stage_label} — {$history->remarks}",
            ]);
        }

        return $items->unique(fn (array $i): string => $i['label'].$i['detail'])->values();
    }

    /**
     * Next planned stage per site (first incomplete stage by order) with
     * its planned end date — real schedule data only.
     *
     * @param  Collection<int, Site>  $sites
     * @return Collection<int, array<string, mixed>>
     */
    private static function nextPlans(Collection $sites): Collection
    {
        return $sites->map(function (Site $site): ?array {
            $next = $site->stages
                ->whereNotIn('status', ['completed', 'approved'])
                ->sortBy('stage_order')
                ->first();

            if ($next === null) {
                return null;
            }

            return [
                'site' => $site,
                'stage' => $next->label,
                'status' => $next->status,
                'planned_end' => $next->planned_end_date,
            ];
        })->filter()->values();
    }

    /**
     * Attach the capped photo payloads needed by the PDF detailed
     * sections. Fetches binary `data` only for the selected ids.
     *
     * @param  Collection<int, array<string, mixed>>  $siteRows
     * @return array<int, array<int, array{id: int, src: string, caption: string|null, taken_at: string|null}>>
     */
    public static function pdfPhotos(Collection $siteRows, Carbon $date): array
    {
        $siteIds = $siteRows->pluck('site.id')->all();
        if ($siteIds === []) {
            return [];
        }

        $candidates = MediaAttachment::whereIn('site_id', $siteIds)
            ->where('media_type', 'photo')
            ->whereDate('created_at', $date->toDateString())
            ->orderBy('created_at')
            ->get(['id', 'site_id', 'filename', 'mime_type', 'created_at'])
            ->groupBy('site_id')
            ->map(fn (Collection $g) => $g->take(self::PDF_PHOTOS_PER_SITE)->pluck('id'))
            ->flatten()
            ->all();

        if ($candidates === []) {
            return [];
        }

        $withData = MediaAttachment::whereIn('id', $candidates)
            ->get(['id', 'site_id', 'filename', 'mime_type', 'data', 'created_at'])
            ->keyBy('id');

        $result = [];
        foreach ($withData as $attachment) {
            $src = self::photoSrc($attachment);
            if ($src === null) {
                continue;
            }

            $result[$attachment->site_id][] = [
                'src' => $src,
                'caption' => $attachment->filename,
                'taken_at' => $attachment->created_at?->format('H:i'),
            ];
        }

        return $result;
    }

    /**
     * Build a data-URI for a stored photo payload.
     */
    private static function photoSrc(MediaAttachment $attachment): ?string
    {
        $raw = (string) $attachment->data;
        $payload = str_contains($raw, ',') && str_starts_with($raw, 'data:')
            ? substr($raw, strpos($raw, ',') + 1)
            : $raw;

        if (base64_decode($payload, true) === false) {
            return null;
        }

        $mime = $attachment->mime_type ?: 'image/jpeg';

        return "data:{$mime};base64,{$payload}";
    }

    /**
     * Stable human-readable report reference.
     */
    private static function reference(Carbon $date, ?int $projectId, ?int $siteId): string
    {
        $scope = $siteId ? 'SITE'.$siteId : ($projectId ? 'PRJ'.$projectId : 'ALL');

        return 'DCR-'.$date->format('Ymd').'-'.$scope;
    }
}
