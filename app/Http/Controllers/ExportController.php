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
use App\Support\DailyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Download a register as CSV.
     */
    public function csv(Request $request, string $type): StreamedResponse
    {
        [$headers, $rows, $filename] = $this->dataset($type, $request->user(), $request);

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::csvSafe(...), $row));
            }
            fclose($out);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Download the operational report as PDF.
     */
    public function pdf(Request $request)
    {
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : $user->visibleSites()->modelKeys();

        $delayed = PhaseTimeline::with('site')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->where(function ($q): void {
                $q->whereColumn('forecast_end_date', '>', 'approved_end_date')
                    ->orWhereColumn('actual_end_date', '>', 'approved_end_date');
            })
            ->latest('approved_start_date')
            ->get();

        $pdf = Pdf::loadView('exports.report', [
            'delayedPhases' => $delayed,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('operational-report-'.now()->format('Y-m-d').'.pdf');
    }

    /**
     * Neutralize spreadsheet formula injection: text cells beginning with
     * =, +, -, @ (or tab/CR) are executed as formulas by Excel/Sheets.
     */
    private static function csvSafe(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || ! preg_match('/^[=+\-@\t\r]/', $value)) {
            return $value;
        }

        return "'".$value;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>, 2: string}
     */
    private function dataset(string $type, User $user, Request $request): array
    {
        $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);
        $projectIds = $user->seesAllSites() ? null : ($user->visibleProjectIds() ?: [0]);

        return match ($type) {
            'daily-logs' => [
                ['ID', 'Date', 'Site', 'Title', 'Supervisor', 'Workers', 'Status', 'Submitted', 'Verified At', 'Review Remarks'],
                DailyLog::with('site', 'user')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->latest('report_date')->latest('id')->get()
                    ->map(fn (DailyLog $l): array => [
                        $l->id, $l->report_date?->toDateString(), $l->site?->name, $l->title,
                        $l->supervisor_name ?: $l->user?->name, $l->worker_count, $l->status,
                        $l->submitted_at, $l->verified_at?->format('Y-m-d H:i:s'), $l->review_remarks,
                    ])->all(),
                'daily-logs',
            ],
            'demands' => [
                ['Code', 'Date', 'Project', 'Site', 'Amount', 'Approved Amount', 'Wallet', 'Payment Mode', 'Status', 'Description', 'Created'],
                Demand::with('project', 'site')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->latest()->get()
                    ->map(fn (Demand $d): array => [
                        $d->code, $d->date?->toDateString(), $d->project?->name, $d->site?->name,
                        $d->amount, $d->approved_amount, $d->wallet_amount, $d->payment_mode,
                        $d->status, $d->description, $d->created_at?->toDateString(),
                    ])->all(),
                'demands',
            ],
            'utilizations' => [
                ['Code', 'Date', 'Demand', 'Project', 'Site', 'Total Amount', 'Status', 'Description', 'Created'],
                Utilization::with('demand', 'project', 'site')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->latest()->get()
                    ->map(fn (Utilization $u): array => [
                        $u->code, $u->date?->toDateString(), $u->demand?->code, $u->project?->name,
                        $u->site?->name, $u->total_amount, $u->status, $u->description, $u->created_at?->toDateString(),
                    ])->all(),
                'utilizations',
            ],
            'requests' => [
                ['Code', 'Site', 'Category', 'Title', 'Priority', 'Status', 'Requested By', 'Submitted', 'Reviewed At', 'Remarks'],
                SiteRequest::with('site', 'requester', 'reviewer')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->latest('submitted_at')->get()
                    ->map(fn (SiteRequest $r): array => [
                        $r->code, $r->site?->name, $r->category, $r->title, $r->priority, $r->status,
                        $r->requester?->name, $r->submitted_at,
                        $r->reviewed_at?->toDateTimeString(), $r->review_remarks,
                    ])->all(),
                'site-requests',
            ],
            'timelines' => [
                ['Site', 'Phase', 'Approved Start', 'Approved End', 'Actual Start', 'Actual End', 'Forecast End', 'Progress %', 'Variance Reason'],
                PhaseTimeline::with('site')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->latest('approved_start_date')->get()
                    ->map(fn (PhaseTimeline $t): array => [
                        $t->site?->name, $t->phase_name,
                        $t->approved_start_date?->toDateString(), $t->approved_end_date?->toDateString(),
                        $t->actual_start_date?->toDateString(), $t->actual_end_date?->toDateString(),
                        $t->forecast_end_date?->toDateString(), $t->progress, $t->variance_reason,
                    ])->all(),
                'phase-timelines',
            ],
            'sites' => [
                ['Code', 'Name', 'Project', 'Location', 'City', 'Manager', 'Supervisor', 'Start Date', 'Budget', 'Progress %', 'Status'],
                Site::with('project', 'manager', 'supervisor')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('sites.id', $siteIds))
                    ->orderBy('name')->get()
                    ->map(fn (Site $s): array => [
                        $s->code, $s->name, $s->project?->name, $s->location, $s->city,
                        $s->manager?->name, $s->supervisor?->name,
                        $s->start_date?->toDateString(), $s->budget, $s->progress, $s->status,
                    ])->all(),
                'sites',
            ],
            'projects' => [
                ['Code', 'Name', 'Client', 'Department', 'City', 'Start', 'End', 'Budget', 'Expenses', 'Status'],
                Project::when($projectIds !== null, fn ($q) => $q->whereIn('projects.id', $projectIds))
                    ->orderBy('name')->get()
                    ->map(fn (Project $p): array => [
                        $p->code, $p->name, $p->client, $p->department, $p->city,
                        $p->start_date?->toDateString(), $p->end_date?->toDateString(),
                        $p->budget, $p->expenses, $p->status,
                    ])->all(),
                'projects',
            ],
            'progress' => [
                ['Site Code', 'Site Name', 'Project', 'Stage', 'Status', 'Progress %', 'Planned Days', 'Started', 'Planned End', 'Actual End', 'Delay Days', 'Delay Reason', 'Delay Acknowledged'],
                SiteStage::with('site.project')
                    ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                    ->orderBy('site_id')->orderBy('stage_order')->get()
                    ->map(fn (SiteStage $s): array => [
                        $s->site?->code, $s->site?->name, $s->site?->project?->name, $s->label,
                        $s->status, $s->progress, $s->planned_duration_days,
                        $s->started_at?->toDateString(), $s->planned_end_date?->toDateString(),
                        $s->completed_at?->toDateString(), $s->delay_days,
                        $s->delay_reason, $s->delay_acknowledged_at?->toDateTimeString(),
                    ])->all(),
                'stage-progress',
            ],
            'daily-report' => self::dailyReportDataset($user, $request),
            default => abort(404),
        };
    }

    /**
     * Site-wise rows of the consolidated daily report for CSV export.
     *
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>, 2: string}
     */
    private function dailyReportDataset(User $user, Request $request): array
    {
        $date = rescue(
            fn () => Carbon::parse((string) $request->query('date', now()->toDateString())),
            now(),
            false,
        );

        $report = DailyReport::build(
            $user,
            $date,
            $request->integer('project_id') ?: null,
            $request->integer('site_id') ?: null,
            $request->query('status'),
        );

        return [
            ['Site', 'Site Code', 'Project', 'Manager', 'Report Status', 'Work Summary', 'Workers', 'Stage Changes', 'Photos', 'Requests', 'Demands', 'Site Progress %'],
            $report['siteRows']->map(fn (array $row): array => [
                $row['site']->name,
                $row['site']->code,
                $row['project']?->name,
                $row['manager'],
                $row['report_status'],
                $row['work_summary'],
                $row['worker_count'],
                $row['stage_changes']->map(fn (array $c): string => "{$c['stage']}: {$c['from']}%->{$c['to']}%")->implode(' | '),
                $row['photo_count'],
                $row['request_count'],
                $row['demand_count'],
                $row['site_progress'],
            ])->all(),
            'daily-report-'.$date->format('Y-m-d'),
        ];
    }
}
