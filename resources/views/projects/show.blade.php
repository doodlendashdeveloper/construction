@extends('layouts.app')

@section('title', $project['name'])

@section('content')
<x-page-header
    pretitle="Project Overview"
    :title="$project['name']"
    :subtitle="$project['code'] . ' · Client: ' . $project['client'] . ' · ' . $project['city']"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project['code']]
    ]"
>
    <x-slot:actions>
        <x-status-badge :status="$project['status']" />
        @if(auth()->user()->canManageProjects() && auth()->user()->canAccessProject($project['id']))
            <a href="{{ route('projects.edit', $project['id']) }}" class="btn btn-light border">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <form action="{{ route('projects.destroy', $project['id']) }}" method="post" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-light border text-danger"
                    data-confirm="Delete project {{ $project['name'] }}? This also removes all its sites, logs, requests, demands and utilizations."
                    data-confirm-title="Delete Project" data-confirm-label="Delete" data-confirm-tone="danger">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </form>
            <button type="button" class="btn btn-light border" data-bs-toggle="modal" data-bs-target="#addProjectSiteModal">
                <i class="bi bi-building-add"></i> Add Site
            </button>
        @endif
        @if(auth()->user()->canManageProjects())
            <a href="{{ route('projects.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Project
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Project KPI Strip (Madni ProjectShow Pattern) --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Completion" :value="$project['progress'] . '%'" icon="bi-speedometer2" tone="primary">
            <x-slot:meta>
                <div class="w-100">
                    <div class="progress mb-2" style="height: 6px;">
                        <div class="progress-bar bg-primary" style="width: {{ $project['progress'] }}%" role="progressbar" aria-valuenow="{{ $project['progress'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div>Across {{ count($projectSites) }} operational {{ count($projectSites) === 1 ? 'site' : 'sites' }}</div>
                </div>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Project Budget" :value="$project['budget_formatted']" icon="bi-wallet2" tone="info" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Expenses" :value="$project['expenses_formatted']" icon="bi-receipt" tone="amber" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Payments" :value="$project['payments_formatted']" icon="bi-cash-stack" tone="success" />
    </div>
</div>

<div class="row g-3 mb-4">
    {{-- Project Profile --}}
    <div class="col-12 col-lg-4">
        <x-card title="Project Profile" class="h-100">
            <dl class="row small mb-0 gy-2">
                <dt class="col-5 text-muted">Project Code</dt>
                <dd class="col-7 font-mono-code fw-semibold mb-0">{{ $project['code'] }}</dd>

                <dt class="col-5 text-muted">Client / Employer</dt>
                <dd class="col-7 mb-0">{{ $project['client'] }}</dd>

                <dt class="col-5 text-muted">Department</dt>
                <dd class="col-7 mb-0">{{ $project['department'] }}</dd>

                <dt class="col-5 text-muted">Location</dt>
                <dd class="col-7 mb-0">{{ $project['address'] }}, {{ $project['city'] }}</dd>

                <dt class="col-5 text-muted">Area / District</dt>
                <dd class="col-7 mb-0">{{ $project['area'] }} &middot; {{ $project['district'] }}</dd>

                <dt class="col-5 text-muted">Schedule</dt>
                <dd class="col-7 mb-0">{{ $project['start_date'] }} &rarr; {{ $project['end_date'] }}</dd>
            </dl>
        </x-card>
    </div>

    {{-- Project Sites List (1 Project -> Many Sites) --}}
    <div class="col-12 col-lg-8" id="project-sites">
        <x-card title="Project Sites" subtitle="All operational sites belonging to {{ $project['name'] }}" :noPadding="true" class="h-100">
            <x-slot:actions>
                @if(auth()->user()->canManageProjects() && auth()->user()->canAccessProject($project['id']))
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectSiteModal">
                        <i class="bi bi-plus-lg"></i> Add Site
                    </button>
                @endif
            </x-slot:actions>
            <div class="od-table-wrap">
                <table class="table od-table">
                    <thead>
                        <tr>
                            <th>Site &amp; Code</th>
                            <th>Site Manager</th>
                            <th>Stage</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projectSites as $site)
                            <tr>
                                <td>
                                    <a href="{{ route('sites.show', $site['id']) }}" class="fw-semibold text-decoration-none">{{ $site['name'] }}</a>
                                    <div class="text-muted small">
                                        <span class="font-mono-code">{{ $site['code'] }}</span> &middot; {{ $site['location'] }}
                                    </div>
                                </td>
                                <td>{{ $site['manager_name'] }}</td>
                                <td><span class="od-badge od-badge-neutral">{{ $site['current_stage_label'] }}</span></td>
                                <td style="min-width: 120px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: {{ $site['progress'] }}%"></div>
                                        </div>
                                        <span class="small fw-semibold tabular-nums">{{ $site['progress'] }}%</span>
                                    </div>
                                </td>
                                <td><x-status-badge :status="$site['status']" /></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('sites.show', $site['id']) }}" class="btn btn-light border">Monitor</a>
                                        @if(auth()->user()->canManageProjects() && auth()->user()->canAccessProject($project['id']))
                                            <button type="button" class="btn btn-light border" title="Assign Site Manager"
                                                data-bs-toggle="modal" data-bs-target="#assignManagerModal"
                                                data-assign-url="{{ route('projects.sites.assign-manager', [$project['id'], $site['id']]) }}"
                                                data-site-name="{{ $site['name'] }}"
                                                data-manager-id="{{ $site->manager_id }}">
                                                <i class="bi bi-person-badge"></i>
                                            </button>
                                        @endif
                                        @if(auth()->user()->canUpdateAnyStage())
                                            <button type="button" class="btn btn-light border" title="Update Stage Progress"
                                                data-bs-toggle="modal" data-bs-target="#progressUpdateModal" data-site-id="{{ $site['id'] }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state icon="bi-buildings" title="No sites added yet" description="Add operational sites to this project to begin tracking daily logs and stages." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>

{{-- Project Team Assignment (Director / Admin) --}}
@if($canAssignTeam)
    <div class="row g-3 mb-4">
        <div class="col-12">
            <x-card title="Project Team" subtitle="Assign Architects and Project Managers to this project. Site-level access is granted separately on each site." class="h-100">
                <form action="{{ route('projects.team', $project['id']) }}" method="post">
                    @csrf
                    @php $selectedTeam = old('user_ids', $projectTeam->pluck('id')->all()); @endphp
                    <div class="row g-3">
                        @forelse($teamUsers as $member)
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="form-check border rounded-3 p-3 h-100" style="background-color: var(--od-bg-subtle);">
                                    <input class="form-check-input" type="checkbox" name="user_ids[]" value="{{ $member->id }}" id="team_{{ $member->id }}" @checked(in_array($member->id, array_map('intval', (array) $selectedTeam), true))>
                                    <label class="form-check-label w-100" for="team_{{ $member->id }}">
                                        <span class="fw-semibold d-block">{{ $member->name }}</span>
                                        <span class="text-muted small">{{ $member->role }}</span>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <x-empty-state icon="bi-people" title="No assignable users" description="Create Architect or Project Manager accounts under Users & Site Access first." />
                            </div>
                        @endforelse
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Saving...">
                            <i class="bi bi-check-lg"></i> Save Team
                        </button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
@endif

{{-- Add Site Modal (Madni project_sites Pattern) --}}
<div class="modal fade" id="addProjectSiteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold fs-6">Add Site to {{ $project['code'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('projects.sites.store', $project['id']) }}" method="post" data-loading-form>
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="modal_site_name" class="form-label required">Site Name</label>
                        <input id="modal_site_name" type="text" name="name" class="form-control" placeholder="e.g., Site Delta — East Utility Block" maxlength="190" required>
                    </div>
                    <div class="mb-3">
                        <label for="modal_site_location" class="form-label">Location / Plot</label>
                        <input id="modal_site_location" type="text" name="location" class="form-control" placeholder="Plot / Sector" maxlength="255">
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label for="modal_site_supervisor" class="form-label">Site Supervisor</label>
                            <select id="modal_site_supervisor" name="supervisor_id" class="form-select">
                                <option value="">Unassigned</option>
                                @foreach($supervisors as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->role }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="modal_site_start" class="form-label">Commencement Date</label>
                            <input id="modal_site_start" type="date" name="start_date" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="modal_site_desc" class="form-label">Description</label>
                        <textarea id="modal_site_desc" name="description" rows="2" class="form-control" placeholder="Site scope or special conditions..." maxlength="5000"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Adding...">Add Site</button>
                </div>
            </form>
        </div>
    </div>
</div>
@php
    $progressSites = $projectSites->map(static fn ($site): array => [
        'id' => $site->id,
        'code' => $site->code,
        'name' => $site->name,
        'stages' => $site->activeStages()->mapWithKeys(static fn ($stage): array => [
            $stage->stage => ['status' => $stage->status, 'progress' => $stage->progress, 'label' => $stage->label],
        ])->all(),
    ]);
@endphp

<x-progress-update-modal :sites="$progressSites" modal-id="progressUpdateModal" />

{{-- Assign Site Manager Modal --}}
<div class="modal fade" id="assignManagerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-6">Assign Site Manager — <span id="assignManagerSiteName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="assignManagerForm" method="post">
                @csrf
                <div class="modal-body">
                    <label for="assignManagerSelect" class="form-label">Site Manager</label>
                    <select id="assignManagerSelect" name="manager_id" class="form-select">
                        <option value="">Unassigned</option>
                        @foreach($siteManagers as $manager)
                            <option value="{{ $manager->id }}">{{ $manager->name }} ({{ $manager->role }})</option>
                        @endforeach
                    </select>
                    <div class="form-text">The selected Site Manager is granted access to this site's operational modules (daily logs, requests, demands, utilizations).</div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('assignManagerModal');
    const form = document.getElementById('assignManagerForm');
    const siteNameEl = document.getElementById('assignManagerSiteName');
    const select = document.getElementById('assignManagerSelect');
    if (!modalEl || !form) {
        return;
    }

    modalEl.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        form.action = trigger?.getAttribute('data-assign-url') || '';
        siteNameEl.textContent = trigger?.getAttribute('data-site-name') || '';
        select.value = trigger?.getAttribute('data-manager-id') || '';
    });
});
</script>
@endsection
