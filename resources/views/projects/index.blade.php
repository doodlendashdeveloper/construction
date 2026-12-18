@extends('layouts.app')

@section('title', 'Construction Projects')

@section('content')
<x-page-header
    pretitle="Project Management"
    title="Construction Projects"
    subtitle="Manage parent construction projects, budgets, and their associated operational sites."
    :count="count($projects)"
    :breadcrumbs="[['label' => 'Projects']]"
>
    <x-slot:actions>
        <a href="{{ route('sites.index') }}" class="btn btn-light border">
            <i class="bi bi-buildings"></i> All Sites
        </a>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('export.csv', 'projects') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canManageProjects())
            <a href="{{ route('projects.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Project
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#projectsTable" searchPlaceholder="Search project code, name, client, city..." :summary="count($projects) . ' projects'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="department" aria-label="Filter by department">
                <option value="">All Departments</option>
                @foreach(\App\Models\Setting::list('projects.departments') as $department)
                    <option value="{{ $department }}">{{ \Illuminate\Support\Str::headline($department) }}</option>
                @endforeach
            </select>
            <select class="form-select form-select-sm w-auto" data-filter-select="status" aria-label="Filter by status">
                <option value="">All Statuses</option>
                @foreach(\App\Models\Setting::list('projects.statuses') as $status)
                    <option value="{{ $status }}">{{ \Illuminate\Support\Str::headline($status) }}</option>
                @endforeach
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="projectsTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th><button type="button" class="od-sort-btn" data-sort-col="0">Project &amp; Code <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="1">Client / Employer <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="2">Department <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="3">Sites <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Budget <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="5">Progress <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="6">Status <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projects as $project)
                    <tr data-filter-row
                        data-department="{{ strtolower($project['department']) }}"
                        data-status="{{ strtolower(str_replace(' ', '-', $project['status'])) }}"
                        data-search="{{ $project['code'] }} {{ $project['name'] }} {{ $project['client'] }} {{ $project['city'] }} {{ $project['department'] }}">
                        <td data-card="header">
                            @php
                                $projectInitials = collect(explode(' ', trim($project['name'])))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
                                $projectTones = ['indigo', 'purple', 'teal', 'cyan', 'green', 'primary'];
                            @endphp
                            <div class="d-flex align-items-center gap-3">
                                <span class="od-stat-icon od-feed-icon od-site-avatar tone-{{ $projectTones[$loop->index % count($projectTones)] }} flex-shrink-0 d-lg-none">{{ $projectInitials }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('projects.show', $project['id']) }}" class="fw-semibold text-decoration-none">{{ $project['name'] }}</a>
                                    <div class="text-muted small">
                                        <span class="font-mono-code">{{ $project['code'] }}</span> &middot; {{ $project['city'] }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td data-card="field" data-sort-value="{{ $project['client'] }}">
                            <div class="fw-medium">{{ $project['client'] }}</div>
                            <div class="text-muted small">{{ $project['start_date'] }} &rarr; {{ $project['end_date'] }}</div>
                        </td>
                        <td data-card="pair-a" data-sort-value="{{ $project['department'] }}"><span class="od-badge od-badge-neutral">{{ $project['department'] }}</span></td>
                        <td data-card="field" data-sort-value="{{ $project['sites_count'] }}">
                            <a href="{{ route('projects.show', $project['id']) }}#project-sites" class="od-badge od-badge-info text-decoration-none tabular-nums">
                                {{ $project['sites_count'] }} {{ $project['sites_count'] === 1 ? 'Site' : 'Sites' }}
                            </a>
                        </td>
                        <td class="tabular-nums fw-semibold" data-card="field" data-sort-value="{{ (float) $project['budget'] }}">{{ $project['budget_formatted'] }}</td>
                        <td data-card="progress" data-sort-value="{{ $project['progress'] }}" style="min-width: 140px;">
                            <div class="od-progress-row">
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: {{ $project['progress'] }}%"></div>
                                </div>
                                <span class="small fw-semibold tabular-nums">{{ $project['progress'] }}%</span>
                            </div>
                        </td>
                        <td data-card="pair-b" data-sort-value="{{ $project['status'] }}"><x-status-badge :status="$project['status']" /></td>
                        <td class="text-end od-actions-cell" data-card="actions">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('projects.show', $project['id']) }}" class="btn btn-light border">Overview</a>
                                @if(auth()->user()->canManageProjects() && auth()->user()->canAccessProject($project['id']))
                                    <a href="{{ route('projects.edit', $project['id']) }}" class="btn btn-light border" title="Edit Project">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('projects.destroy', $project['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Project"
                                            data-confirm="Delete project {{ $project['name'] }}? This also removes all its sites, logs, requests, demands and utilizations."
                                            data-confirm-title="Delete Project" data-confirm-label="Delete" data-confirm-tone="danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-folder2-open" title="No construction projects found" description="Create a construction project to manage its sites, budget, and progress." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="8">
                        <x-empty-state icon="bi-search" title="No matching projects" description="Try clearing your search or changing the department/status filters." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
