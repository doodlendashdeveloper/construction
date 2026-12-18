@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $dashTitles = [
        'Administrator' => ['Executive Operations Dashboard', 'Portfolio-wide oversight across all projects, sites, approvals, and system access.'],
        'HOD' => ['HOD Approval Dashboard', 'Organization-wide operational overview with the pending approval queue front and center.'],
        'Project Manager' => ['Project Management Dashboard', 'Progress and schedule health across the projects assigned to you.'],
        'Site Manager' => ['Site Operations Dashboard', 'Demands, utilizations, and requests across your assigned sites.'],
    ];
    [$dashTitle, $dashSubtitle] = $dashTitles[$dashboardRole] ?? $dashTitles['Administrator'];
@endphp

<x-page-header
    pretitle="Construction Operations"
    :title="$dashTitle"
    :subtitle="$dashSubtitle"
    :breadcrumbs="[['label' => 'Dashboard']]"
>
    <x-slot:actions>
        @if($dashboardRole === 'Site Manager')
            <a href="{{ route('utilizations.create') }}" class="btn btn-light border">
                <i class="bi bi-clipboard2-data"></i> New Utilization
            </a>
            <a href="{{ route('requests.create') }}" class="btn btn-light border">
                <i class="bi bi-inbox"></i> New Request
            </a>
            <a href="{{ route('demands.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Demand
            </a>
        @else
            @if($canSubmitOperational ?? false)
                <a href="{{ route('requests.create') }}" class="btn btn-light border">
                    <i class="bi bi-inbox"></i> New Request
                </a>
            @endif
            @if($canSubmitLogs ?? false)
                <a href="{{ route('daily-logs.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Submit Daily Log
                </a>
            @endif
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Needs Attention strip — decision-first actionable items --}}
@php
    $attentionItems = collect([
        ...($dashboardRole === 'Site Manager' ? [] : [
            ['count' => $stats['pending_requests'] ?? 0, 'label' => ($canApprove ?? false) ? 'Pending HOD approvals' : 'Pending site requests', 'hint' => ($canApprove ?? false) ? 'Site requests awaiting review' : 'Requests awaiting HOD review', 'url' => route('requests.index'), 'icon' => 'bi-inbox', 'tone' => 'warning'],
            ['count' => $stats['delayed_phases'] ?? 0, 'label' => 'Delayed phases', 'hint' => 'Schedule variance requires attention', 'url' => route('timelines.index'), 'icon' => 'bi-exclamation-triangle', 'tone' => 'danger'],
        ]),
        ['count' => $stats['pending_demands'] ?? 0, 'label' => 'Demands awaiting approval', 'hint' => 'Resource demands pending HOD review', 'url' => $canApprove ? route('approvals.index') : route('demands.index'), 'icon' => 'bi-receipt', 'tone' => 'info'],
        ['count' => $stats['pending_utilizations'] ?? 0, 'label' => 'Utilizations awaiting approval', 'hint' => 'Usage records pending HOD review', 'url' => $canApprove ? route('approvals.index') : route('utilizations.index'), 'icon' => 'bi-clipboard2-data', 'tone' => 'primary'],
    ])->filter(fn (array $item): bool => $item['count'] > 0)->values();
@endphp

@if($attentionItems->isNotEmpty())
    <div class="row g-3 mb-4">
        @foreach($attentionItems as $item)
            <div class="col-12 col-md-4">
                <a href="{{ $item['url'] }}" class="od-attention-card tone-{{ $item['tone'] }} d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi {{ $item['icon'] }}"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="od-attention-count tabular-nums">{{ $item['count'] }}</div>
                        <div class="fw-semibold small">{{ $item['label'] }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ $item['hint'] }} &rarr;</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endif

{{-- Next action banner — one clear thing to do --}}
@php
    $pendingApprovalTotal = ($stats['pending_requests'] ?? 0) + ($stats['pending_demands'] ?? 0) + ($stats['pending_utilizations'] ?? 0);
    $smPendingTotal = ($roleFocus['my_pending_demands'] ?? 0) + ($roleFocus['my_pending_utils'] ?? 0) + ($roleFocus['my_pending_requests'] ?? 0);
@endphp

@if(($canApprove ?? false) && $pendingApprovalTotal > 0)
    <div class="alert alert-warning d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-4 py-3">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-check2-square fs-5"></i>
            <div>
                <div class="fw-semibold">{{ $pendingApprovalTotal }} item{{ $pendingApprovalTotal === 1 ? '' : 's' }} awaiting your approval</div>
                <div class="small text-muted">Site requests, demands, and utilizations are waiting in the approval queue.</div>
            </div>
        </div>
        <a href="{{ route('approvals.index') }}" class="btn btn-warning btn-sm text-nowrap">Review approvals &rarr;</a>
    </div>
@elseif($dashboardRole === 'Site Manager' && $smPendingTotal > 0)
    <div class="alert alert-info d-flex align-items-center gap-2 mb-4 py-2">
        <i class="bi bi-hourglass-split"></i>
        <span class="small"><strong>{{ $smPendingTotal }}</strong> of your submissions are awaiting approval — you'll see the decision once the HOD reviews them.</span>
    </div>
@endif

{{-- Administrator: user & access overview --}}
@if($adminStats)
    <x-card title="User & Access Overview" subtitle="Accounts, role distribution, and account status" class="mb-4">
        <x-slot:actions>
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-light border">Manage Users</a>
        </x-slot:actions>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="od-stat-icon tone-primary"><i class="bi bi-people"></i></span>
                <div>
                    <div class="fw-bold tabular-nums">{{ $adminStats['total'] }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Total users</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="od-stat-icon tone-success"><i class="bi bi-person-check"></i></span>
                <div>
                    <div class="fw-bold tabular-nums">{{ $adminStats['active'] }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Active</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="od-stat-icon tone-danger"><i class="bi bi-person-x"></i></span>
                <div>
                    <div class="fw-bold tabular-nums">{{ $adminStats['suspended'] }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Suspended</div>
                </div>
            </div>
            <span class="vr d-none d-md-block"></span>
            <div class="d-flex flex-wrap gap-2">
                @foreach($adminStats['by_role'] as $role => $total)
                    <span class="od-badge od-badge-neutral">{{ $role }} · {{ $total }}</span>
                @endforeach
            </div>
        </div>
    </x-card>
@endif

{{-- Project Director: stage approval summary --}}
@if(($roleFocus['kind'] ?? null) === 'director')
    <x-card title="Stage Approvals" subtitle="Design submissions and BOQ uploads awaiting your decision" class="mb-4">
        <x-slot:actions>
            <a href="{{ route('stages.index') }}" class="btn btn-sm btn-primary">Open Stages</a>
        </x-slot:actions>
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <a href="{{ route('stages.index') }}" class="od-attention-card tone-info d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-pencil-ruler"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_design_reviews'] }}</div>
                        <div class="fw-semibold small">Design reviews (2D/3D)</div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-md-4">
                <a href="{{ route('stages.index') }}" class="od-attention-card tone-amber d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-file-earmark-spreadsheet"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_boq'] }}</div>
                        <div class="fw-semibold small">BOQ in progress</div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-md-4">
                <div class="od-attention-card tone-primary d-flex align-items-center gap-3">
                    <span class="od-attention-icon"><i class="bi bi-folder2-open"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['projects'] }}</div>
                        <div class="fw-semibold small">Projects</div>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
@endif

{{-- HOD: BOQ approval summary --}}
@if(($roleFocus['kind'] ?? null) === 'hod')
    <x-card title="BOQ Approvals" subtitle="Bill of Quantities submissions awaiting your decision" class="mb-4">
        <x-slot:actions>
            <a href="{{ route('stages.index') }}" class="btn btn-sm btn-primary">Open Stages</a>
        </x-slot:actions>
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <a href="{{ route('stages.index') }}" class="od-attention-card tone-warning d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-file-earmark-spreadsheet"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_boq_reviews'] }}</div>
                        <div class="fw-semibold small">BOQ under review</div>
                    </div>
                </a>
            </div>
        </div>
    </x-card>
@endif

{{-- PM: assigned projects + approval workload --}}
@if(($roleFocus['kind'] ?? null) === 'pm')
    <x-card title="My Projects" subtitle="Projects assigned to you or created by you" class="mb-4">
        <x-slot:actions>
            <a href="{{ route('approvals.index') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-check2-square"></i> Approval Queue
            </a>
        </x-slot:actions>
        <div class="d-flex flex-wrap gap-2 mb-3">
            @forelse($roleFocus['projects'] as $project)
                <a href="{{ route('projects.show', $project['id']) }}" class="od-badge od-badge-neutral text-decoration-none d-inline-flex align-items-center gap-2">
                    <i class="bi bi-folder2-open"></i> {{ $project['name'] }}
                    <span class="text-muted">· {{ $project['sites_count'] }} sites</span>
                </a>
            @empty
                <span class="text-muted small">No projects assigned yet — ask an Administrator to assign you under Users &amp; Site Access.</span>
            @endforelse
        </div>
        <div class="row g-2">
            <div class="col-6 col-md-3">
                <a href="{{ route('approvals.index') }}" class="od-attention-card tone-warning d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-inbox"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_requests'] }}</div>
                        <div class="fw-semibold small">Requests</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('approvals.index') }}" class="od-attention-card tone-info d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-receipt"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_demands'] }}</div>
                        <div class="fw-semibold small">Demands</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('approvals.index') }}" class="od-attention-card tone-primary d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-clipboard2-data"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_utilizations'] }}</div>
                        <div class="fw-semibold small">Utilizations</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('daily-logs.index') }}" class="od-attention-card tone-cyan d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-journal-check"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['pending_logs'] }}</div>
                        <div class="fw-semibold small">Logs to verify</div>
                    </div>
                </a>
            </div>
        </div>
    </x-card>
@endif

{{-- Site Manager: personal workload --}}
@if(($roleFocus['kind'] ?? null) === 'sm')
    <x-card title="My Workload" subtitle="Demands, utilizations, and requests on your assigned sites" class="mb-4">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <a href="{{ route('demands.index') }}" class="od-attention-card tone-purple d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-receipt"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['my_pending_demands'] }}</div>
                        <div class="fw-semibold small">Pending demands</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('utilizations.index') }}" class="od-attention-card tone-green d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-clipboard2-data"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['my_pending_utils'] }}</div>
                        <div class="fw-semibold small">Pending utilizations</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('requests.index') }}" class="od-attention-card tone-amber d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-inbox"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['my_pending_requests'] }}</div>
                        <div class="fw-semibold small">Pending requests</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <div class="od-attention-card tone-cyan d-flex align-items-center gap-3">
                    <span class="od-attention-icon"><i class="bi bi-check2-circle"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['my_approved_demands'] }}</div>
                        <div class="fw-semibold small">Approved demands</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="od-attention-card tone-primary d-flex align-items-center gap-3">
                    <span class="od-attention-icon"><i class="bi bi-geo-alt"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['my_sites'] }}</div>
                        <div class="fw-semibold small">My sites</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('daily-logs.index') }}" class="od-attention-card tone-cyan d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi bi-journal-check"></i></span>
                    <div>
                        <div class="od-attention-count tabular-nums">{{ $roleFocus['my_logs'] }}</div>
                        <div class="fw-semibold small">My daily logs</div>
                    </div>
                </a>
            </div>
        </div>
    </x-card>
@endif

{{-- Site Manager: recent demands, utilizations & requests --}}
@if($dashboardRole === 'Site Manager')
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-4">
            <x-card title="Recent Demands" subtitle="Latest demands on your sites" :noPadding="true">
                <x-slot:actions>
                    <a href="{{ route('demands.index') }}" class="btn btn-sm btn-light border">View All</a>
                </x-slot:actions>
                <div class="list-group list-group-flush">
                    @forelse($smDemands as $demand)
                        <a href="{{ route('demands.show', $demand['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start justify-content-between gap-2">
                            <span class="min-w-0">
                                <span class="font-mono-code text-primary small">{{ $demand['code'] }}</span>
                                <span class="fw-semibold ms-1 d-block text-truncate">{{ $demand['description'] ?? $demand['title'] ?? 'Demand' }}</span>
                                <span class="text-muted small">{{ $demand['site_name'] ?? $demand->site?->name }}</span>
                            </span>
                            <x-status-badge :status="$demand['status']" />
                        </a>
                    @empty
                        <x-empty-state icon="bi-receipt" title="No demands yet" description="Create your first demand to get started." />
                    @endforelse
                </div>
            </x-card>
        </div>
        <div class="col-12 col-lg-4">
            <x-card title="Recent Utilizations" subtitle="Latest utilization records on your sites" :noPadding="true">
                <x-slot:actions>
                    <a href="{{ route('utilizations.index') }}" class="btn btn-sm btn-light border">View All</a>
                </x-slot:actions>
                <div class="list-group list-group-flush">
                    @forelse($smUtils as $util)
                        <a href="{{ route('utilizations.show', $util['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start justify-content-between gap-2">
                            <span class="min-w-0">
                                <span class="font-mono-code text-primary small">{{ $util['code'] }}</span>
                                <span class="fw-semibold ms-1 d-block text-truncate">{{ $util['description'] ?? 'Utilization' }}</span>
                                <span class="text-muted small">{{ $util['site_name'] ?? $util->site?->name }}</span>
                            </span>
                            <x-status-badge :status="$util['status']" />
                        </a>
                    @empty
                        <x-empty-state icon="bi-clipboard2-data" title="No utilizations yet" description="Utilize an approved demand to record usage." />
                    @endforelse
                </div>
            </x-card>
        </div>
        <div class="col-12 col-lg-4">
            <x-card title="Recent Requests" subtitle="Latest site requests on your sites" :noPadding="true">
                <x-slot:actions>
                    <a href="{{ route('requests.index') }}" class="btn btn-sm btn-light border">View All</a>
                </x-slot:actions>
                <div class="list-group list-group-flush">
                    @forelse($smRequests as $request)
                        <a href="{{ route('requests.show', $request['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start justify-content-between gap-2">
                            <span class="min-w-0">
                                <span class="font-mono-code text-primary small">{{ $request['code'] }}</span>
                                <span class="fw-semibold ms-1 d-block text-truncate">{{ $request['title'] ?? $request['description'] ?? 'Request' }}</span>
                                <span class="text-muted small">{{ $request['site_name'] ?? $request->site?->name }}</span>
                            </span>
                            <x-status-badge :status="$request['status']" />
                        </a>
                    @empty
                        <x-empty-state icon="bi-inbox" title="No requests yet" description="Submit a site request to get started." />
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
@endif

@if($dashboardRole !== 'Site Manager')
{{-- Operations Overview Banner (Madni + Printing_Software Pattern) --}}
<div class="od-overview-banner d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <span class="od-stat-icon tone-primary">
            <i class="bi bi-building-gear"></i>
        </span>
        <div>
            <div class="fw-bold">Portfolio Operations Overview</div>
            <div class="text-muted small">
                Monitoring <strong>{{ $stats['active_sites'] ?? 0 }} active sites</strong> across
                <strong>{{ $stats['total_projects'] ?? 0 }} projects</strong>
                @if(($stats['delayed_phases'] ?? 0) > 0)
                    &middot; <span class="text-danger fw-semibold">{{ $stats['delayed_phases'] }} delayed phases require review</span>
                @endif
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">
                <i class="bi bi-folder2-open"></i> All Projects
            </a>
        @endif
        <a href="{{ route('sites.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-buildings"></i> All Sites
        </a>
        <a href="{{ route('stages.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-diagram-3"></i> Stage Matrix
        </a>
        @if($canSubmitOperational ?? false)
            <a href="{{ route('requests.create') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-inbox"></i> New Request
            </a>
        @endif
    </div>
</div>

{{-- Primary KPI Row — actionable metrics first --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Total Projects"
            :value="$stats['total_projects'] ?? 0"
            icon="bi-folder2-open"
            tone="primary"
        >
            <x-slot:meta>
                <span class="text-success fw-semibold">{{ $stats['active_sites'] ?? 0 }} active sites</span>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Overall Progress"
            :value="($stats['avg_completion'] ?? 0) . '%'"
            icon="bi-speedometer2"
            tone="success"
        >
            <x-slot:meta>
                Across active construction phases
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Pending Stages"
            :value="$stats['pending_stages'] ?? 0"
            icon="bi-arrow-repeat"
            tone="info"
        >
            <x-slot:meta>
                In progress or under review
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Completed Stages"
            :value="$stats['completed_stages'] ?? 0"
            icon="bi-check2-circle"
            tone="success"
        >
            <x-slot:meta>
                Across all sites
            </x-slot:meta>
        </x-stat-card>
    </div>
</div>

{{-- Secondary Financial & Resource Summaries --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <x-stat-card
            label="Approved Portfolio Budget"
            :value="$stats['budget_formatted'] ?? 'PKR 0'"
            icon="bi-wallet2"
            tone="cyan"
        >
            <x-slot:meta>
                Spent: <span class="fw-semibold">{{ $stats['expense_formatted'] ?? 'PKR 0' }}</span>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-12 col-md-4">
        <x-stat-card
            label="Active Demands"
            :value="$stats['demands_total_formatted'] ?? 'PKR 0'"
            icon="bi-receipt-cutoff"
            tone="purple"
        >
            <x-slot:meta>
                {{ $stats['demands_count'] ?? 0 }} demands · <span class="fw-semibold text-warning">{{ $stats['pending_demands'] ?? 0 }} pending</span>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-12 col-md-4">
        <x-stat-card
            label="Verified Utilizations"
            :value="$stats['utilizations_total_formatted'] ?? 'PKR 0'"
            icon="bi-clipboard2-check"
            tone="green"
        >
            <x-slot:meta>
                <span class="fw-semibold text-success">{{ $stats['utilization_rate'] ?? 0 }}%</span> of approved demand funds
            </x-slot:meta>
        </x-stat-card>
    </div>
</div>

{{-- Recent Projects List --}}
<div class="row g-3 mb-4">
    <div class="col-12">
        <x-card title="Recent Projects" subtitle="Latest construction projects and their progress" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">View All Projects</a>
            </x-slot:actions>
            <div class="od-table-wrap">
                <table class="table od-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Start Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentProjects as $project)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $project['name'] }}</div>
                                    <div class="text-muted small font-mono-code">{{ $project['code'] }}</div>
                                </td>
                                <td><span class="od-badge od-badge-neutral">{{ \Illuminate\Support\Str::headline($project['department'] ?? 'N/A') }}</span></td>
                                <td><x-status-badge :status="$project['status']" /></td>
                                <td style="min-width: 120px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: {{ round($project['sites_avg_progress'] ?? 0) }}%"></div>
                                        </div>
                                        <span class="small fw-semibold tabular-nums">{{ round($project['sites_avg_progress'] ?? 0) }}%</span>
                                    </div>
                                </td>
                                <td class="text-muted small">{{ $project['start_date'] }}</td>
                                <td class="text-end">
                                    <a href="{{ route('projects.show', $project['id']) }}" class="btn btn-sm btn-light border">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state icon="bi-folder2-open" title="No projects yet" description="Create a construction project to get started." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>

{{-- Charts Row --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <x-card title="Monthly Demand vs. Utilization Trend" subtitle="Operational fund drawdown across active sites">
            <x-slot:actions>
                @if(auth()->user()->isManagement())
                    <a href="{{ route('reports.index') }}" class="btn btn-sm btn-light border">Detailed Report</a>
                @endif
            </x-slot:actions>
            <div class="od-chart-box">
                <canvas data-chart-type="bar-line" data-chart-payload='@json($charts["monthly_trend"] ?? [])'></canvas>
            </div>
        </x-card>
    </div>
    <div class="col-12 col-lg-4">
        <x-card title="Sites by Construction Stage" subtitle="2D Design, 3D Design, BOQ, Construction">
            <div class="od-chart-box">
                <canvas data-chart-type="doughnut" data-chart-payload='@json($charts["stage_distribution"] ?? [])'></canvas>
            </div>
        </x-card>
    </div>
</div>

{{-- Site Progress Summaries & Delayed Phases / Upcoming Milestones --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-7">
        <x-card title="Active Site Progress & Current Stage" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('sites.index') }}" class="btn btn-sm btn-light border">All Sites</a>
            </x-slot:actions>
            <div class="od-table-wrap">
                <table class="table od-table">
                    <thead>
                        <tr>
                            <th>Site</th>
                            <th>Current Stage</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siteSummaries as $site)
                            @php
                                $siteInitials = collect(explode(' ', trim($site['name'])))
                                    ->filter()
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->take(2)
                                    ->implode('');
                                $siteTones = ['primary', 'indigo', 'purple', 'teal', 'cyan', 'green'];
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="od-stat-icon od-feed-icon od-site-avatar tone-{{ $siteTones[$loop->index % count($siteTones)] }} flex-shrink-0">{{ $siteInitials }}</span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold">{{ $site['name'] }}</div>
                                            <div class="text-muted small font-mono-code">{{ $site['code'] }} &middot; {{ $site['project_name'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="od-badge od-badge-neutral">{{ $site['current_stage_label'] }}</span></td>
                                <td style="min-width: 130px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: {{ $site['progress'] }}%"></div>
                                        </div>
                                        <span class="small fw-semibold tabular-nums">{{ $site['progress'] }}%</span>
                                    </div>
                                </td>
                                <td><x-status-badge :status="$site['status']" /></td>
                                <td class="text-end od-actions-cell">
                                    <a href="{{ route('sites.show', $site['id']) }}" class="btn btn-sm btn-light border">Monitor</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty-state icon="bi-buildings" title="No sites available" description="Sites linked to your projects will appear here." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    <div class="col-12 col-xl-5">
        <x-card title="Delayed Phases & Upcoming Milestones" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('timelines.index') }}" class="btn btn-sm btn-light border">Full Timeline</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($milestones as $milestone)
                    <div class="list-group-item px-3 py-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">{{ $milestone['phase_name'] }}</div>
                                <div class="text-muted small">{{ $milestone['site_name'] }} &middot; Target: {{ $milestone['approved_end_date'] }}</div>
                            </div>
                            <x-status-badge :status="$milestone['status']" />
                        </div>
                        <div class="mt-2">
                            <x-timeline-bar
                                :approvedLeft="$milestone['approved_left']"
                                :approvedWidth="$milestone['approved_width']"
                                :actualLeft="$milestone['actual_left']"
                                :actualWidth="$milestone['actual_width']"
                                :delayed="$milestone['delay_days'] > 0"
                                :completed="$milestone['status'] === 'completed'"
                            />
                            <div class="d-flex justify-content-between small text-muted mt-1">
                                <span>Progress: <strong class="tabular-nums">{{ $milestone['progress'] }}%</strong></span>
                                @if($milestone['delay_days'] > 0)
                                    <span class="text-danger fw-semibold">+{{ $milestone['delay_days'] }} days variance</span>
                                @else
                                    <span class="text-success fw-semibold">On schedule</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="bi-calendar-check" title="No upcoming milestones" description="Phase timelines will show schedule comparisons here." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>

{{-- Recent Daily Progress Reports & Pending Site Requests --}}
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <x-card title="Recent Daily Progress Logs" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('daily-logs.index') }}" class="btn btn-sm btn-light border">View All</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                    <a href="{{ route('daily-logs.show', $log['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start gap-3">
                        <span class="od-stat-icon od-feed-icon tone-teal flex-shrink-0">
                            <i class="bi bi-journal-check"></i>
                        </span>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-flex justify-content-between align-items-start gap-2">
                                <span class="fw-semibold">{{ $log['title'] }}</span>
                                <span class="od-badge od-badge-neutral tabular-nums flex-shrink-0">{{ $log['worker_count'] }} workers</span>
                            </span>
                            <span class="text-muted small d-block">{{ $log['site_name'] }} &middot; Supervisor: {{ $log['supervisor_name'] }}</span>
                            <span class="text-secondary small mt-1 d-block text-truncate">{{ $log['work_summary'] }}</span>
                            <span class="text-muted mt-1 d-block" style="font-size: 0.72rem;">
                                <i class="bi bi-calendar3 me-1"></i>{{ $log['report_date'] }} &middot; Reported by {{ $log['reported_by'] }}
                            </span>
                        </span>
                    </a>
                @empty
                    <x-empty-state icon="bi-journal-text" title="No daily logs yet" description="Field supervisors can submit daily progress logs with media." />
                @endforelse
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-card :title="($canApprove ?? false) ? 'Pending Site Requests (HOD Queue)' : 'Pending Site Requests'" :noPadding="true">
            <x-slot:actions>
                @if($canApprove)
                    <a href="{{ route('approvals.index') }}" class="btn btn-sm btn-primary">Approval Queue</a>
                @endif
                <a href="{{ route('requests.index') }}" class="btn btn-sm btn-light border">Manage Queue</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($pendingRequests as $req)
                    <a href="{{ route('requests.show', $req['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start gap-3">
                        <span class="od-stat-icon od-feed-icon tone-indigo flex-shrink-0">
                            <i class="bi bi-inbox"></i>
                        </span>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-flex justify-content-between align-items-start gap-2">
                                <span class="min-w-0">
                                    <span class="font-mono-code text-primary small">{{ $req['code'] }}</span>
                                    <span class="fw-semibold ms-1">{{ $req['title'] }}</span>
                                </span>
                                <x-status-badge :status="$req['status']" />
                            </span>
                            <span class="text-muted small d-block">{{ $req['site_name'] }} &middot; {{ $req['category'] }}</span>
                            <span class="text-muted mt-1 d-block" style="font-size: 0.72rem;">
                                Submitted {{ $req['submitted_at'] }} by {{ $req['requested_by'] }}
                            </span>
                        </span>
                    </a>
                @empty
                    <x-empty-state icon="bi-check2-circle" title="All caught up" description="There are no pending site requests awaiting HOD approval." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>
@endif

{{-- Stage Delay Alert Popup --}}
@if(isset($delayAlerts) && $delayAlerts->isNotEmpty())
<div class="modal fade" id="delayAlertModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom bg-warning bg-opacity-10">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>
                    Stage Delay Alert
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">
                    The following stages have exceeded their planned duration. Please acknowledge each delay by providing a reason.
                </p>
                <div class="d-flex flex-column gap-3">
                    @foreach($delayAlerts as $alert)
                        <div class="border rounded-3 p-3" style="background: var(--od-bg-subtle);">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="fw-semibold">{{ $alert->site->name }} ({{ $alert->site->code }})</div>
                                    <div class="text-muted small">{{ $alert->label }}</div>
                                </div>
                                <span class="badge bg-danger">+{{ $alert->delay_days }} days</span>
                            </div>
                            <div class="small text-muted mb-2">
                                Planned: {{ $alert->planned_duration_days }} days | Elapsed: {{ $alert->elapsed_days }} days | Started: {{ $alert->started_at?->toDateString() ?? '—' }}
                            </div>
                            <form action="{{ route('stages.acknowledge-delay', $alert->id) }}" method="post" class="d-flex flex-column gap-2">
                                @csrf
                                <textarea name="delay_reason" class="form-control" rows="2" placeholder="Reason for delay (required)..." required maxlength="2000"></textarea>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-primary">Acknowledge Delay</button>
                                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Remind Me Later</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var delayModal = document.getElementById('delayAlertModal');
        if (delayModal) {
            var modal = new bootstrap.Modal(delayModal);
            modal.show();
        }
    });
</script>
@endpush
@endif
@endsection
