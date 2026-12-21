@extends('layouts.app')

@section('title', 'Daily Site Report')

@section('content')
@php
    $r = $report;
    $s = $r['summary'];
    $reportDate = $r['date']->format('l, d F Y');
@endphp

<x-page-header
    pretitle="Analytics & Access"
    title="Daily Site Report"
    :subtitle="$reportDate.' — consolidated end-of-day report across '.($s['sites']).' site(s) in '.$r['scope'].'.'"
    :breadcrumbs="[['label' => 'Reports', 'url' => route('reports.index')], ['label' => 'Daily Site Report']]"
>
    <x-slot:actions>
        @if(auth()->user()->canAccessModule('export.'))
            <a href="{{ route('export.csv', ['type' => 'daily-report'] + request()->only(['date', 'project_id', 'site_id', 'status'])) }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        <a href="{{ route('reports.daily.pdf', request()->query()) }}" class="btn btn-light border" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </a>
        <button type="button" class="btn btn-light border" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
    </x-slot:actions>
</x-page-header>

{{-- Filter Bar --}}
<x-card class="mb-4">
    <form class="row g-3 align-items-end" method="get" action="{{ route('reports.daily') }}">
        <div class="col-6 col-md-3">
            <label class="form-label">Report Date</label>
            <input type="date" name="date" class="form-control" value="{{ $filters['date'] }}" max="{{ now()->toDateString() }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Project</label>
            <select name="project_id" class="form-select" data-od-select2>
                <option value="">All Projects</option>
                @foreach($projects as $project)
                    <option value="{{ $project->id }}" @selected((string) $filters['project_id'] === (string) $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">Site</label>
            <select name="site_id" class="form-select" data-od-select2>
                <option value="">All Sites</option>
                @foreach($sites as $site)
                    <option value="{{ $site->id }}" @selected((string) $filters['site_id'] === (string) $site->id)>{{ $site->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">Report Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach(['verified' => 'Verified', 'submitted' => 'Submitted', 'returned' => 'Returned', 'draft' => 'Draft', 'missing' => 'Missing'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">View Report</button>
        </div>
    </form>
</x-card>

{{-- Executive Summary --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Reporting Coverage" :value="$s['coverage'].'%'" icon="bi-pie-chart" tone="primary"
            :meta="$s['received'].' of '.$s['sites'].' sites reported'" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Reports Verified" :value="$s['verified']" icon="bi-check2-circle" tone="success"
            :meta="$s['pending_verification'].' awaiting verification'" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Missing Reports" :value="$s['missing']" icon="bi-exclamation-circle" tone="danger"
            :meta="$s['returned'].' returned · '.$s['draft'].' draft'" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Workforce Reported" :value="$s['workforce']" icon="bi-people" tone="info"
            :meta="$s['stage_activities'].' stage activities'" />
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat-card label="Projects" :value="$s['projects']" icon="bi-buildings" tone="primary" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Requests Raised" :value="$s['requests']" icon="bi-chat-square-text" tone="warning" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Demands Raised" :value="$s['demands']" icon="bi-cash-stack" tone="warning" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Utilizations" :value="$s['utilizations']" icon="bi-box-seam" tone="info" /></div>
</div>

{{-- Management Attention --}}
@if($r['attention']->isNotEmpty())
<x-card title="Management Attention Required" class="mb-4">
    <div class="od-table-wrap">
        <table class="table od-table mb-0">
            <thead>
                <tr><th style="width: 120px;">Severity</th><th style="width: 220px;">Item</th><th>Detail</th></tr>
            </thead>
            <tbody>
                @foreach($r['attention'] as $item)
                    <tr>
                        <td>
                            @if($item['severity'] === 'high')
                                <span class="od-badge od-badge-danger">High</span>
                            @else
                                <span class="od-badge od-badge-warning">Medium</span>
                            @endif
                        </td>
                        <td class="fw-semibold">{{ $item['label'] }}</td>
                        <td class="small">{{ $item['detail'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
@endif

{{-- Project-wise Overview --}}
<x-card title="Project-wise Overview" :noPadding="true" class="mb-4">
    <div class="od-table-wrap">
        <table class="table od-table mb-0">
            <thead>
                <tr>
                    <th>Project</th>
                    <th class="text-center">Sites</th>
                    <th class="text-center">Reports</th>
                    <th class="text-center">Missing</th>
                    <th style="min-width: 140px;">Coverage</th>
                    <th class="text-center">Workforce</th>
                    <th class="text-center">Avg Progress</th>
                    <th class="text-center">Delayed Sites</th>
                </tr>
            </thead>
            <tbody>
                @forelse($r['projects'] as $p)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $p['project']?->name ?? '—' }}</div>
                            <div class="text-muted small font-mono-code">{{ $p['project']?->code }}</div>
                        </td>
                        <td class="text-center tabular-nums">{{ $p['total_sites'] }}</td>
                        <td class="text-center tabular-nums">{{ $p['reports_received'] }}</td>
                        <td class="text-center tabular-nums">
                            @if($p['missing'] > 0)<span class="text-danger fw-semibold">{{ $p['missing'] }}</span>@else 0 @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 8px;">
                                    <div class="progress-bar {{ $p['coverage'] >= 80 ? 'bg-success' : ($p['coverage'] >= 50 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ $p['coverage'] }}%"></div>
                                </div>
                                <span class="tabular-nums small fw-semibold">{{ $p['coverage'] }}%</span>
                            </div>
                        </td>
                        <td class="text-center tabular-nums">{{ $p['workforce'] }}</td>
                        <td class="text-center tabular-nums">{{ $p['avg_progress'] }}%</td>
                        <td class="text-center">
                            @if($p['delayed_sites'] > 0)
                                <span class="od-badge od-badge-danger">{{ $p['delayed_sites'] }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No sites in scope for the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

{{-- Site-wise Reporting Summary --}}
@foreach($r['projects'] as $projectSummary)
    @php $projectRows = $r['siteRows']->where('site.project_id', $projectSummary['project']?->id)->values(); @endphp
    @if($projectRows->isNotEmpty())
        <x-card :title="$projectSummary['project']?->name ?? 'Sites'" subtitle="{{ $projectRows->count() }} site(s)" :noPadding="true" class="mb-4">
            <div class="od-table-wrap">
                <table class="table od-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Site</th>
                            <th>Site Manager</th>
                            <th>Report</th>
                            <th>Today's Work</th>
                            <th class="text-center">Workers</th>
                            <th>Stage Activity</th>
                            <th class="text-center">Photos</th>
                            <th class="text-center">Req / Dem</th>
                            <th class="text-center">Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($projectRows as $i => $row)
                            @php $site = $row['site']; @endphp
                            <tr data-bs-toggle="collapse" data-bs-target="#dsite-{{ $site->id }}" style="cursor: pointer;">
                                <td class="text-muted tabular-nums">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $site->name }}</div>
                                    <div class="text-muted small font-mono-code">{{ $site->code }}</div>
                                </td>
                                <td class="small">{{ $row['manager'] }}</td>
                                <td><x-status-badge :status="$row['report_status']" /></td>
                                <td class="small" style="max-width: 260px;">
                                    @if($row['work_summary'])
                                        {{ \Illuminate\Support\Str::limit($row['work_summary'], 90) }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center tabular-nums">{{ $row['worker_count'] ?? '—' }}</td>
                                <td class="small">
                                    @forelse($row['stage_changes']->take(2) as $change)
                                        <div>{{ $change['stage'] }}: {{ $change['from'] }}% → {{ $change['to'] }}%</div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                    @if($row['stage_changes']->count() > 2)
                                        <div class="text-muted">+{{ $row['stage_changes']->count() - 2 }} more</div>
                                    @endif
                                </td>
                                <td class="text-center tabular-nums">{{ $row['photo_count'] ?: '—' }}</td>
                                <td class="text-center tabular-nums small">
                                    @if($row['request_count'] + $row['demand_count'] > 0)
                                        {{ $row['request_count'] }}/{{ $row['demand_count'] }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <div class="progress" style="height: 8px; width: 60px;">
                                            <div class="progress-bar bg-primary" style="width: {{ $row['site_progress'] }}%"></div>
                                        </div>
                                        <span class="tabular-nums small fw-semibold">{{ $row['site_progress'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                            <tr class="collapse" id="dsite-{{ $site->id }}">
                                <td colspan="10" class="p-0">
                                    <div class="p-3" style="background: var(--od-bg-subtle);">
                                        <div class="row g-3">
                                            <div class="col-12 col-lg-6">
                                                <h6 class="fw-semibold mb-2">Daily Work Summary</h6>
                                                @if($row['log'])
                                                    <p class="small mb-2">{{ $row['work_summary'] ?: 'No summary recorded.' }}</p>
                                                    <dl class="row small mb-0">
                                                        <dt class="col-5 text-muted">Reported by</dt><dd class="col-7">{{ $row['log']->user?->name }}{{ $row['log']->submitted_at ? ' · '.$row['log']->submitted_at : '' }}</dd>
                                                        <dt class="col-5 text-muted">Supervisor</dt><dd class="col-7">{{ $row['supervisor'] ?: '—' }}</dd>
                                                        <dt class="col-5 text-muted">Workers</dt><dd class="col-7 tabular-nums">{{ $row['worker_count'] ?? '—' }}</dd>
                                                        @if($row['log']->review_remarks)
                                                            <dt class="col-5 text-muted">Review remarks</dt><dd class="col-7">{{ $row['log']->review_remarks }}</dd>
                                                        @endif
                                                    </dl>
                                                @else
                                                    <p class="small text-muted mb-0">No daily report submitted for this date.</p>
                                                @endif
                                            </div>
                                            <div class="col-12 col-lg-6">
                                                <h6 class="fw-semibold mb-2">Stage Progress Changes</h6>
                                                @if($row['stage_changes']->isNotEmpty())
                                                    <table class="table table-sm table-borderless mb-2">
                                                        <thead><tr><th>Stage</th><th>From</th><th>To</th><th>Δ</th><th>Remarks</th></tr></thead>
                                                        <tbody>
                                                            @foreach($row['stage_changes'] as $change)
                                                                <tr>
                                                                    <td>{{ $change['stage'] }}</td>
                                                                    <td class="tabular-nums">{{ $change['from'] }}%</td>
                                                                    <td class="tabular-nums">{{ $change['to'] }}%</td>
                                                                    <td class="tabular-nums {{ $change['delta'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $change['delta'] >= 0 ? '+' : '' }}{{ $change['delta'] }}%</td>
                                                                    <td class="small text-muted">{{ \Illuminate\Support\Str::limit($change['remarks'], 60) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                @else
                                                    <p class="small text-muted mb-2">No stage transitions recorded today.</p>
                                                @endif
                                                @if($row['photos']->isNotEmpty())
                                                    <h6 class="fw-semibold mb-2">Photos ({{ $row['photo_count'] }})</h6>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        @foreach($row['photos']->take(8) as $photo)
                                                            <a href="{{ route('media.file', $photo->id) }}" target="_blank" class="border rounded overflow-hidden d-inline-block" style="width: 72px; height: 72px;">
                                                                <img src="{{ route('media.file', $photo->id) }}" alt="{{ $photo->filename }}" class="w-100 h-100" style="object-fit: cover;" loading="lazy">
                                                            </a>
                                                        @endforeach
                                                        @if($row['photo_count'] > 8)
                                                            <span class="text-muted small align-self-center">+{{ $row['photo_count'] - 8 }} more</span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
@endforeach

@if($r['siteRows']->isEmpty())
    <x-card class="mb-4">
        <x-empty-state icon="bi-calendar-x" title="No sites in scope" description="No sites match the selected filters for this date." />
    </x-card>
@endif

{{-- Consolidated Stage Activity --}}
@if($r['stageActivity']->isNotEmpty())
<x-card title="Consolidated Stage Activity" subtitle="Stage transitions recorded on this date" :noPadding="true" class="mb-4">
    <div class="od-table-wrap">
        <table class="table od-table mb-0">
            <thead>
                <tr><th>Stage</th><th class="text-center">Sites Active</th><th class="text-center">Avg From</th><th class="text-center">Avg To</th><th class="text-center">Net Δ</th><th class="text-center">Delay Flags</th></tr>
            </thead>
            <tbody>
                @foreach($r['stageActivity'] as $activity)
                    <tr>
                        <td class="fw-semibold">{{ $activity['stage'] }}</td>
                        <td class="text-center tabular-nums">{{ $activity['sites'] }}</td>
                        <td class="text-center tabular-nums">{{ $activity['from'] }}%</td>
                        <td class="text-center tabular-nums">{{ $activity['to'] }}%</td>
                        <td class="text-center tabular-nums {{ $activity['to'] - $activity['from'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $activity['to'] - $activity['from'] >= 0 ? '+' : '' }}{{ $activity['to'] - $activity['from'] }}%</td>
                        <td class="text-center">
                            @if($activity['delayed'] > 0)<span class="od-badge od-badge-danger">{{ $activity['delayed'] }}</span>@else <span class="text-muted">—</span> @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
@endif

{{-- Requests, Demands & Utilization --}}
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-4">
        <x-card title="Site Requests" subtitle="Raised on this date" :noPadding="true" class="h-100">
            <div class="od-table-wrap">
                <table class="table od-table mb-0">
                    <thead><tr><th>Request</th><th>Site</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($r['requests'] as $request)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $request->title }}</div>
                                    <div class="text-muted small">{{ $request->category }} · {{ $request->requester?->name }}</div>
                                </td>
                                <td class="small">{{ $request->site?->name }}</td>
                                <td><x-status-badge :status="$request->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No requests raised.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
    <div class="col-12 col-lg-4">
        <x-card title="Demands" subtitle="Dated on this date" :noPadding="true" class="h-100">
            <div class="od-table-wrap">
                <table class="table od-table mb-0">
                    <thead><tr><th>Demand</th><th>Site</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($r['demands'] as $demand)
                            <tr>
                                <td>
                                    <div class="fw-semibold small font-mono-code">{{ $demand->code }}</div>
                                    <div class="text-muted small">{{ $demand->creator?->name }}</div>
                                </td>
                                <td class="small">{{ $demand->site?->name }}</td>
                                <td><x-status-badge :status="$demand->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No demands recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
    <div class="col-12 col-lg-4">
        <x-card title="Resource Utilization" subtitle="Dated on this date" :noPadding="true" class="h-100">
            <div class="od-table-wrap">
                <table class="table od-table mb-0">
                    <thead><tr><th>Item</th><th>Site</th><th class="text-end">Qty</th></tr></thead>
                    <tbody>
                        @forelse($r['utilizationItems'] as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $item->head }}</div>
                                    <div class="text-muted small">{{ $item->vendor ?: $item->utilization?->user?->name }}</div>
                                </td>
                                <td class="small">{{ $item->utilization?->site?->name }}</td>
                                <td class="text-end tabular-nums small">{{ $item->quantity }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No utilization recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>

{{-- Missing Reports --}}
@if($r['missing']->isNotEmpty())
<x-card title="Missing Reports — Not Submitted" :noPadding="true" class="mb-4">
    <div class="od-table-wrap">
        <table class="table od-table mb-0">
            <thead>
                <tr><th>Site</th><th>Project</th><th>Site Manager</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach($r['missing'] as $row)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $row['site']->name }}</div>
                            <div class="text-muted small font-mono-code">{{ $row['site']->code }}</div>
                        </td>
                        <td class="small">{{ $row['project']?->name }}</td>
                        <td class="small">{{ $row['manager'] }}</td>
                        <td><span class="od-badge od-badge-danger">Not Submitted</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
@endif

{{-- Next Day Plan --}}
@if($r['nextPlans']->isNotEmpty())
<x-card title="Upcoming Planned Stages" subtitle="Next incomplete stage per site" :noPadding="true" class="mb-4">
    <div class="od-table-wrap">
        <table class="table od-table mb-0">
            <thead>
                <tr><th>Site</th><th>Next Stage</th><th>Stage Status</th><th>Planned End</th></tr>
            </thead>
            <tbody>
                @foreach($r['nextPlans'] as $plan)
                    <tr>
                        <td class="fw-semibold">{{ $plan['site']->name }}</td>
                        <td>{{ $plan['stage'] }}</td>
                        <td><x-status-badge :status="$plan['status']" /></td>
                        <td class="text-nowrap">{{ $plan['planned_end']?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
@endif

<x-card>
    <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted">
        <div>
            <strong>Report Reference:</strong> <span class="font-mono-code">{{ $r['reference'] }}</span> ·
            <strong>Prepared by:</strong> {{ $r['preparedBy'] }} ·
            <strong>Generated:</strong> {{ $r['generatedAt']->format('d M Y, h:i A') }}
        </div>
        <div>System-generated report — {{ $r['company'] }}</div>
    </div>
</x-card>
@endsection
