@extends('layouts.app')

@section('title', 'Construction Sites')

@section('content')
<x-page-header
    pretitle="Site Operations"
    title="Construction Sites"
    subtitle="Monitor individual operational sites across company construction projects."
    :count="count($sites)"
    :breadcrumbs="[['label' => 'Sites']]"
>
    <x-slot:actions>
        <a href="{{ route('projects.index') }}" class="btn btn-light border">
            <i class="bi bi-folder2-open"></i> All Projects
        </a>
        <a href="{{ route('stages.index') }}" class="btn btn-light border">
            <i class="bi bi-diagram-3"></i> Stage Matrix
        </a>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('export.csv', 'sites') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canSubmitDailyLogs())
            <a href="{{ route('daily-logs.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Log Daily Progress
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#sitesTable" searchPlaceholder="Search site code, name, city, project..." :summary="count($sites) . ' sites'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="project" data-od-select2 aria-label="Filter by project">
                <option value="">All Projects</option>
                @foreach($projects as $project)
                    <option value="{{ $project['code'] }}">{{ $project['code'] }} — {{ $project['name'] }}</option>
                @endforeach
            </select>
            <select class="form-select form-select-sm w-auto" data-filter-select="status" data-od-select2 aria-label="Filter by status">
                <option value="">All Statuses</option>
                @foreach(\App\Models\Setting::list('sites.statuses') as $status)
                    <option value="{{ $status }}">{{ \Illuminate\Support\Str::headline($status) }}</option>
                @endforeach
            </select>
            <select class="form-select form-select-sm w-auto" data-filter-select="stage" data-od-select2 aria-label="Filter by stage">
                <option value="">All Stages</option>
                @foreach(\App\Models\SiteStage::configuredStages() as $stage)
                    <option value="{{ $stage['label'] }}">{{ $stage['label'] }}</option>
                @endforeach
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="sitesTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th><button type="button" class="od-sort-btn" data-sort-col="0">Site &amp; Code <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="1">Project <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Site Manager</th>
                    <th>Current Stage</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Progress <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sites as $site)
                    <tr data-filter-row
                        data-project="{{ strtolower($site['erp_project_code']) }}"
                        data-status="{{ strtolower(str_replace(' ', '-', $site['status'])) }}"
                        data-stage="{{ $site['current_stage_label'] }}"
                        data-search="{{ $site['code'] }} {{ $site['name'] }} {{ $site['project_name'] }} {{ $site['city'] }} {{ $site['manager_name'] }} {{ $site['priority'] }}">
                        <td data-card="header">
                            @php
                                $siteInitials = collect(explode(' ', trim($site['name'])))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
                                $siteTones = ['primary', 'indigo', 'purple', 'teal', 'cyan', 'green'];
                            @endphp
                            <div class="d-flex align-items-center gap-3">
                                <span class="od-stat-icon od-feed-icon od-site-avatar tone-{{ $siteTones[$loop->index % count($siteTones)] }} flex-shrink-0 d-lg-none">{{ $siteInitials }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('sites.show', $site['id']) }}" class="fw-semibold text-decoration-none">{{ $site['name'] }}</a>
                                    <div class="text-muted small">
                                        <span class="font-mono-code">{{ $site['code'] }}</span> &middot; {{ $site['city'] }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td data-card="field">
                            <a href="{{ route('projects.show', $site['project_id']) }}" class="fw-medium text-decoration-none">{{ $site['project_name'] }}</a>
                            <div class="text-muted small font-mono-code">#{{ $site['erp_project_code'] }}</div>
                        </td>
                        <td data-card="field">
                            {{ $site['manager_name'] }}
                            @if($site['supervisor_name'])
                                <div class="text-muted" style="font-size: 0.72rem;">Sup: {{ $site['supervisor_name'] }}</div>
                            @endif
                        </td>
                        <td data-card="pair-a">
                            <span class="od-badge od-badge-neutral">{{ $site['current_stage_label'] }}</span>
                            @if(($site['priority'] ?? 'normal') !== 'normal')
                                <span class="od-badge {{ $site['priority_badge_class'] }}">{{ \Illuminate\Support\Str::headline($site['priority']) }}</span>
                            @endif
                        </td>
                        <td data-card="progress" data-sort-value="{{ $site['progress'] }}" style="min-width: 140px;">
                            <div class="od-progress-row">
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: {{ $site['progress'] }}%"></div>
                                </div>
                                <span class="small fw-semibold tabular-nums">{{ $site['progress'] }}%</span>
                            </div>
                        </td>
                        <td data-card="pair-b"><x-status-badge :status="$site['status']" /></td>
                        <td class="text-end od-actions-cell" data-card="actions">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('sites.show', $site['id']) }}" class="btn btn-light border">Monitor</a>
                                @if(auth()->user()->canSubmitDailyLogs() && auth()->user()->canAccessSite($site['id']))
                                    <a href="{{ route('daily-logs.create', ['site_id' => $site['id']]) }}" class="btn btn-light border" title="Add Daily Log">
                                        <i class="bi bi-journal-plus"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-buildings" title="No construction sites found" description="Sites associated with company projects will appear here." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="7">
                        <x-empty-state icon="bi-search" title="No matching sites" description="Try clearing your search or changing the status/stage filters." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
