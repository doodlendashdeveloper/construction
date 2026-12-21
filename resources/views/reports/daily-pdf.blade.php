<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daily Construction Progress Report — {{ $report['date']->format('d M Y') }}</title>
    <style>
        @page { margin: 1.4cm 1.2cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
        .cover { border-bottom: 3px solid #0f766e; padding-bottom: 10px; margin-bottom: 14px; }
        .cover table { width: 100%; border-collapse: collapse; }
        .cover td { vertical-align: top; }
        h1 { font-size: 17px; margin: 0 0 3px; color: #0f172a; }
        .subtitle { font-size: 10px; color: #475569; margin-bottom: 2px; }
        .meta { font-size: 8.5px; color: #64748b; }
        .meta strong { color: #334155; }
        h2 { font-size: 11.5px; margin: 16px 0 6px; padding: 4px 8px; background: #f0fdfa; border-left: 3px solid #0f766e; color: #0f766e; }
        h3 { font-size: 10px; margin: 10px 0 4px; color: #334155; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-size: 8px; text-transform: uppercase; letter-spacing: 0.03em; color: #475569; }
        .num { text-align: right; }
        .ctr { text-align: center; }
        .empty { color: #94a3b8; font-style: italic; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px; }
        .kpis td { border: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 7px 8px; text-align: center; width: 16.6%; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; }
        .kpi-value { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .kpi-sub { font-size: 7.5px; color: #64748b; margin-top: 1px; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 7.5px; font-weight: bold; }
        .b-green { background: #dcfce7; color: #166534; }
        .b-amber { background: #fef3c7; color: #92400e; }
        .b-red { background: #fee2e2; color: #991b1b; }
        .b-gray { background: #f1f5f9; color: #475569; }
        .b-blue { background: #dbeafe; color: #1e40af; }
        .site-block { page-break-inside: avoid; margin-bottom: 10px; border: 1px solid #e2e8f0; border-radius: 4px; }
        .site-head { background: #f8fafc; padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
        .site-head .name { font-size: 10.5px; font-weight: bold; color: #0f172a; }
        .site-head .sub { font-size: 8px; color: #64748b; }
        .site-body { padding: 6px 8px; }
        .cols { width: 100%; border-collapse: collapse; }
        .cols td { border: none; padding: 0; vertical-align: top; }
        .cols .col { width: 50%; padding-right: 10px; }
        .cols .col + .col { padding-right: 0; padding-left: 10px; border-left: 1px solid #e2e8f0; }
        .lbl { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-top: 5px; }
        .photos { margin-top: 4px; }
        .photos img { width: 62px; height: 62px; object-fit: cover; border: 1px solid #e2e8f0; margin: 0 4px 4px 0; }
        .sev-high { color: #991b1b; font-weight: bold; }
        .sev-med { color: #92400e; font-weight: bold; }
        .footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #e2e8f0; font-size: 7.5px; color: #94a3b8; }
        .progress-note { font-size: 7.5px; color: #64748b; }
    </style>
</head>
<body>
@php
    $r = $report;
    $s = $r['summary'];
    $dateLabel = $r['date']->format('d F Y (l)');

    $statusBadge = function (string $status): string {
        return match ($status) {
            'verified' => '<span class="badge b-green">VERIFIED</span>',
            'submitted' => '<span class="badge b-blue">SUBMITTED</span>',
            'returned' => '<span class="badge b-amber">RETURNED</span>',
            'draft' => '<span class="badge b-gray">DRAFT</span>',
            default => '<span class="badge b-red">NOT SUBMITTED</span>',
        };
    };
@endphp

{{-- SECTION 01 — COVER / HEADER --}}
<div class="cover">
    <table>
        <tr>
            <td style="width: 70%;">
                <h1>DAILY CONSTRUCTION PROGRESS REPORT</h1>
                <div class="subtitle">{{ $r['company'] }} · {{ $r['scope'] }}</div>
            </td>
            <td style="width: 30%; text-align: right;">
                <div class="meta">
                    <strong>Report Ref:</strong> {{ $r['reference'] }}<br>
                    <strong>Report Date:</strong> {{ $dateLabel }}<br>
                    <strong>Generated:</strong> {{ $r['generatedAt']->format('d M Y, h:i A') }}<br>
                    <strong>Prepared By:</strong> {{ $r['preparedBy'] }}
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- SECTION 02 — EXECUTIVE SUMMARY --}}
<h2>Executive Summary</h2>
<table class="kpis">
    <tr>
        <td><div class="kpi-label">Eligible Sites</div><div class="kpi-value">{{ $s['sites'] }}</div><div class="kpi-sub">{{ $s['projects'] }} project(s)</div></td>
        <td><div class="kpi-label">Reports Received</div><div class="kpi-value">{{ $s['received'] }}</div><div class="kpi-sub">{{ $s['verified'] }} verified</div></td>
        <td><div class="kpi-label">Coverage</div><div class="kpi-value">{{ $s['coverage'] }}%</div><div class="kpi-sub">{{ $s['missing'] }} missing</div></td>
        <td><div class="kpi-label">Workforce</div><div class="kpi-value">{{ $s['workforce'] }}</div><div class="kpi-sub">workers reported</div></td>
        <td><div class="kpi-label">Stage Activities</div><div class="kpi-value">{{ $s['stage_activities'] }}</div><div class="kpi-sub">transitions today</div></td>
        <td><div class="kpi-label">Requests / Demands</div><div class="kpi-value">{{ $s['requests'] }} / {{ $s['demands'] }}</div><div class="kpi-sub">{{ $s['utilizations'] }} utilization(s)</div></td>
    </tr>
</table>

{{-- SECTION 03 — PROJECT-WISE OVERVIEW --}}
<h2>Project-wise Overview</h2>
<table>
    <thead>
        <tr>
            <th>Project</th><th class="ctr">Sites</th><th class="ctr">Reports</th><th class="ctr">Missing</th>
            <th style="width: 90px;">Coverage</th><th class="ctr">Workforce</th><th class="ctr">Avg Progress</th><th class="ctr">Delayed</th>
        </tr>
    </thead>
    <tbody>
        @forelse($r['projects'] as $p)
            <tr>
                <td><strong>{{ $p['project']?->name ?? '—' }}</strong><br><span style="color:#64748b;">{{ $p['project']?->code }}</span></td>
                <td class="ctr">{{ $p['total_sites'] }}</td>
                <td class="ctr">{{ $p['reports_received'] }}</td>
                <td class="ctr">{{ $p['missing'] > 0 ? $p['missing'] : '—' }}</td>
                <td>{{ $p['coverage'] }}%</td>
                <td class="ctr">{{ $p['workforce'] }}</td>
                <td class="ctr">{{ $p['avg_progress'] }}%</td>
                <td class="ctr">{{ $p['delayed_sites'] > 0 ? $p['delayed_sites'] : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">No projects in scope.</td></tr>
        @endforelse
    </tbody>
</table>

{{-- SECTION 04 — SITE-WISE REPORTING SUMMARY --}}
<h2>Site-wise Reporting Summary</h2>
<table>
    <thead>
        <tr>
            <th style="width: 22px;">#</th><th>Site</th><th>Project</th><th>Manager</th><th>Report</th>
            <th>Today's Work</th><th class="ctr">Workers</th><th>Stage Activity</th><th class="ctr">Photos</th><th class="ctr">Progress</th>
        </tr>
    </thead>
    <tbody>
        @foreach($r['siteRows'] as $i => $row)
            @php $site = $row['site']; @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $site->name }}</strong><br><span style="color:#64748b;">{{ $site->code }}</span></td>
                <td>{{ $site->project?->name }}</td>
                <td>{{ $row['manager'] }}</td>
                <td>{!! $statusBadge($row['report_status']) !!}</td>
                <td style="font-size: 8px; max-width: 180px;">{{ \Illuminate\Support\Str::limit($row['work_summary'] ?? '—', 110) }}</td>
                <td class="ctr">{{ $row['worker_count'] ?? '—' }}</td>
                <td style="font-size: 8px;">
                    @forelse($row['stage_changes']->take(2) as $change)
                        {{ $change['stage'] }}: {{ $change['from'] }}→{{ $change['to'] }}%<br>
                    @empty — @endforelse
                </td>
                <td class="ctr">{{ $row['photo_count'] ?: '—' }}</td>
                <td class="ctr">{{ $row['site_progress'] }}%</td>
            </tr>
        @endforeach
    </tbody>
</table>

{{-- SECTION 05 — DETAILED SITE REPORTS --}}
<h2>Detailed Site Reports</h2>
@foreach($r['siteRows'] as $row)
    @php $site = $row['site']; $sitePhotos = $r['photos'][$site->id] ?? []; @endphp
    <div class="site-block">
        <div class="site-head">
            <table>
                <tr>
                    <td style="width: 75%;">
                        <span class="name">{{ $site->name }}</span> <span class="sub">({{ $site->code }})</span><br>
                        <span class="sub">{{ $site->project?->name }} · Manager: {{ $row['manager'] }} · Site progress: {{ $row['site_progress'] }}%</span>
                    </td>
                    <td style="width: 25%; text-align: right;">{!! $statusBadge($row['report_status']) !!}</td>
                </tr>
            </table>
        </div>
        <div class="site-body">
            <table class="cols">
                <tr>
                    <td class="col">
                        <div class="lbl">Daily Work Summary</div>
                        @if($row['log'])
                            <div style="font-size: 8.5px;">{{ $row['work_summary'] ?: 'No summary recorded.' }}</div>
                            <div style="font-size: 8px; color: #64748b; margin-top: 3px;">
                                Reported by {{ $row['log']->user?->name }}{{ $row['log']->submitted_at ? ' at '.$row['log']->submitted_at : '' }}
                                · Supervisor: {{ $row['supervisor'] ?: '—' }}
                                · Workers: {{ $row['worker_count'] ?? '—' }}
                            </div>
                            @if($row['log']->review_remarks)
                                <div style="font-size: 8px; color: #92400e; margin-top: 2px;">Review: {{ $row['log']->review_remarks }}</div>
                            @endif
                        @else
                            <div class="empty" style="font-size: 8.5px;">No daily report submitted for this date.</div>
                        @endif
                    </td>
                    <td class="col">
                        <div class="lbl">Stage Progress Changes</div>
                        @if($row['stage_changes']->isNotEmpty())
                            <table>
                                <thead><tr><th>Stage</th><th class="ctr">From</th><th class="ctr">To</th><th class="ctr">Δ</th></tr></thead>
                                <tbody>
                                    @foreach($row['stage_changes'] as $change)
                                        <tr>
                                            <td style="font-size: 8px;">{{ $change['stage'] }}</td>
                                            <td class="ctr" style="font-size: 8px;">{{ $change['from'] }}%</td>
                                            <td class="ctr" style="font-size: 8px;">{{ $change['to'] }}%</td>
                                            <td class="ctr" style="font-size: 8px; color: {{ $change['delta'] >= 0 ? '#166534' : '#991b1b' }};">{{ $change['delta'] >= 0 ? '+' : '' }}{{ $change['delta'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="empty" style="font-size: 8.5px;">No stage transitions recorded today.</div>
                        @endif
                    </td>
                </tr>
            </table>
            @if($sitePhotos !== [])
                <div class="lbl">Photographic Evidence ({{ count($sitePhotos) }}{{ $row['photo_count'] > count($sitePhotos) ? ' of '.$row['photo_count'] : '' }})</div>
                <div class="photos">
                    @foreach($sitePhotos as $photo)
                        <img src="{{ $photo['src'] }}" alt="{{ $photo['caption'] }}">
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endforeach

{{-- SECTION 06 — CONSOLIDATED STAGE PROGRESS --}}
@if($r['stageActivity']->isNotEmpty())
<h2>Consolidated Stage Progress</h2>
<table>
    <thead>
        <tr><th>Stage</th><th class="ctr">Sites Active</th><th class="ctr">Avg From</th><th class="ctr">Avg To</th><th class="ctr">Net Δ</th><th class="ctr">Delay Flags</th></tr>
    </thead>
    <tbody>
        @foreach($r['stageActivity'] as $activity)
            <tr>
                <td>{{ $activity['stage'] }}</td>
                <td class="ctr">{{ $activity['sites'] }}</td>
                <td class="ctr">{{ $activity['from'] }}%</td>
                <td class="ctr">{{ $activity['to'] }}%</td>
                <td class="ctr">{{ $activity['to'] - $activity['from'] >= 0 ? '+' : '' }}{{ $activity['to'] - $activity['from'] }}%</td>
                <td class="ctr">{{ $activity['delayed'] > 0 ? $activity['delayed'] : '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- SECTION 07 — REQUESTS AND DEMANDS --}}
<h2>Requests &amp; Demands Raised Today</h2>
<table>
    <thead>
        <tr><th>Type</th><th>Ref / Title</th><th>Project</th><th>Site</th><th>Category</th><th>Raised By</th><th>Status</th></tr>
    </thead>
    <tbody>
        @forelse($r['requests'] as $request)
            <tr>
                <td><span class="badge b-blue">Request</span></td>
                <td>{{ $request->title }}</td>
                <td>{{ $request->site?->project?->name }}</td>
                <td>{{ $request->site?->name }}</td>
                <td>{{ $request->category }}</td>
                <td>{{ $request->requester?->name }}</td>
                <td>{{ ucfirst($request->status) }}</td>
            </tr>
        @empty
        @endforelse
        @forelse($r['demands'] as $demand)
            <tr>
                <td><span class="badge b-amber">Demand</span></td>
                <td>{{ $demand->code }}</td>
                <td>{{ $demand->site?->project?->name }}</td>
                <td>{{ $demand->site?->name }}</td>
                <td>—</td>
                <td>{{ $demand->creator?->name }}</td>
                <td>{{ ucfirst($demand->status) }}</td>
            </tr>
        @empty
        @endforelse
        @if($r['requests']->isEmpty() && $r['demands']->isEmpty())
            <tr><td colspan="7" class="empty">No requests or demands raised on this date.</td></tr>
        @endif
    </tbody>
</table>

{{-- SECTION 08 — RESOURCE UTILIZATION --}}
@if($r['utilizationItems']->isNotEmpty())
<h2>Resource Utilization</h2>
<table>
    <thead>
        <tr><th>Head / Item</th><th>Vendor</th><th>Site</th><th>Recorded By</th><th class="num">Quantity</th><th class="num">Amount</th></tr>
    </thead>
    <tbody>
        @foreach($r['utilizationItems'] as $item)
            <tr>
                <td>{{ $item->head }}</td>
                <td>{{ $item->vendor ?: '—' }}</td>
                <td>{{ $item->utilization?->site?->name }}</td>
                <td>{{ $item->utilization?->user?->name }}</td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ $item->amount ? number_format((float) $item->amount, 2) : '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- SECTION 09 — MANAGEMENT ATTENTION --}}
@if($r['attention']->isNotEmpty())
<h2>Management Attention Required</h2>
<table>
    <thead><tr><th style="width: 90px;">Severity</th><th style="width: 170px;">Item</th><th>Detail</th></tr></thead>
    <tbody>
        @foreach($r['attention'] as $item)
            <tr>
                <td class="{{ $item['severity'] === 'high' ? 'sev-high' : 'sev-med' }}">{{ strtoupper($item['severity']) }}</td>
                <td>{{ $item['label'] }}</td>
                <td style="font-size: 8px;">{{ $item['detail'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- SECTION 10 — MISSING REPORTS --}}
@if($r['missing']->isNotEmpty())
<h2>Missing Reports — Not Submitted</h2>
<table>
    <thead><tr><th>Site</th><th>Project</th><th>Site Manager</th><th>Status</th></tr></thead>
    <tbody>
        @foreach($r['missing'] as $row)
            <tr>
                <td><strong>{{ $row['site']->name }}</strong> <span style="color:#64748b;">({{ $row['site']->code }})</span></td>
                <td>{{ $row['project']?->name }}</td>
                <td>{{ $row['manager'] }}</td>
                <td><span class="badge b-red">NOT SUBMITTED</span></td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- SECTION 11 — NEXT DAY PLAN --}}
@if($r['nextPlans']->isNotEmpty())
<h2>Upcoming Planned Stages</h2>
<table>
    <thead><tr><th>Site</th><th>Next Stage</th><th>Stage Status</th><th>Planned End</th></tr></thead>
    <tbody>
        @foreach($r['nextPlans'] as $plan)
            <tr>
                <td>{{ $plan['site']->name }}</td>
                <td>{{ $plan['stage'] }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $plan['status'])) }}</td>
                <td>{{ $plan['planned_end']?->format('d M Y') ?? '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- SECTION 12 — FOOTER --}}
<div class="footer">
    Generated by {{ $r['preparedBy'] }} on {{ $r['generatedAt']->format('d M Y \a\t h:i A') }} ·
    Reporting date: {{ $dateLabel }} · Ref: {{ $r['reference'] }} ·
    This is a system-generated report from {{ $r['company'] }}. Figures reflect records available at generation time.
</div>
</body>
</html>
