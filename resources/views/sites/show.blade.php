@extends('layouts.app')

@section('title', $site['name'])

@section('content')
<x-page-header
    :title="$site['name']"
    :subtitle="$site['code'] . ' · Linked Project: ' . $site['project_name'] . ' (' . $site['erp_project_code'] . ')'"
    :breadcrumbs="[
        ['label' => 'Sites', 'url' => route('sites.index')],
        ['label' => $site['code']]
    ]"
>
    <x-slot:actions>
        <x-status-badge :status="$site['status']" />
        @if($canManage)
            <a href="{{ route('sites.edit', $site['id']) }}" class="btn btn-light border">
                <i class="bi bi-pencil"></i> Edit Site
            </a>
        @endif
        @if(auth()->user()->canSubmitOperational())
            <a href="{{ route('requests.create', ['site_id' => $site['id']]) }}" class="btn btn-light border">
                <i class="bi bi-inbox"></i> New Site Request
            </a>
        @endif
        @if(auth()->user()->canSubmitDailyLogs())
            <a href="{{ route('daily-logs.create', ['site_id' => $site['id']]) }}" class="btn btn-primary">
                <i class="bi bi-journal-plus"></i> Log Daily Progress
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Site Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Overall Progress" :value="$site['progress'] . '%'" icon="bi-speedometer2" tone="primary" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Current Stage" :value="$site['current_stage_label']" icon="bi-diagram-3" tone="info" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Daily Logs" :value="count($siteLogs)" icon="bi-journal-check" tone="success" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Open Requests" :value="count($siteRequests)" icon="bi-inbox" tone="amber" />
    </div>
</div>

{{-- Lifecycle Pipeline --}}
<x-card title="Construction Stage Progression" subtitle="Design, BOQ, Construction, Signage &amp; Branding, Handover" class="mb-4">
    <x-slot:actions>
        @if(collect($siteStages)->contains(fn ($stage) => ($stage['can_update'] ?? false) || ($stage['can_approve'] ?? false)))
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#siteProgressModal">
                <i class="bi bi-pencil-square"></i> Update Progress
            </button>
        @endif
        <a href="{{ route('stages.index') }}" class="btn btn-sm btn-light border">All Stages</a>
    </x-slot:actions>
    <x-stage-stepper
        :stages="$siteStages"
        :site-id="$site->id"
        :site-code="$site->code"
        :site-name="$site->name"
        quick-modal-id="siteQuickModal"
        delay-modal-id="siteDelayAckModal"
    />
</x-card>

<div class="row g-3 mb-4">
    {{-- Site Details & Assigned Team --}}
    <div class="col-12 col-lg-4">
        <x-card title="Operational Profile" class="h-100">
            <dl class="row small mb-0 gy-2">
                <dt class="col-5 text-muted">Site Code</dt>
                <dd class="col-7 font-mono-code fw-semibold mb-0">{{ $site['code'] }}</dd>

                <dt class="col-5 text-muted">Project</dt>
                <dd class="col-7 mb-0">
                    <a href="{{ route('projects.show', $site['project_id']) }}" class="fw-medium text-decoration-none">{{ $site['project_name'] }}</a>
                </dd>

                <dt class="col-5 text-muted">Location</dt>
                <dd class="col-7 mb-0">{{ $site['location'] }}, {{ $site['city'] }}</dd>

                <dt class="col-5 text-muted">Site Manager</dt>
                <dd class="col-7 mb-0">{{ $site['manager_name'] }}</dd>

                <dt class="col-5 text-muted">Supervisor</dt>
                <dd class="col-7 mb-0">{{ $site['supervisor_name'] ?? 'Unassigned' }}</dd>

                <dt class="col-5 text-muted">Commenced</dt>
                <dd class="col-7 mb-0">{{ $site['start_date'] ?? '—' }}</dd>

                <dt class="col-5 text-muted">Priority</dt>
                <dd class="col-7 mb-0"><span class="od-badge {{ $site['priority_badge_class'] }}">{{ \Illuminate\Support\Str::headline($site['priority'] ?? 'normal') }}</span></dd>

                <dt class="col-5 text-muted">Assigned Crew</dt>
                <dd class="col-7 mb-0">{{ $site['assigned_users_count'] }} authorized personnel</dd>

                <dt class="col-5 text-muted">Budget</dt>
                <dd class="col-7 tabular-nums fw-semibold mb-0">{{ $site['budget_formatted'] }}</dd>

                @if($site['description'])
                    <dt class="col-5 text-muted">Description</dt>
                    <dd class="col-7 mb-0">{{ $site['description'] }}</dd>
                @endif
            </dl>
        </x-card>
    </div>

    {{-- Site Phase Timeline --}}
    <div class="col-12 col-lg-8">
        <x-card title="Phase Timeline Comparison" subtitle="Approved schedule vs. actual/forecast dates" class="h-100">
            <x-slot:actions>
                <a href="{{ route('timelines.index') }}" class="btn btn-sm btn-light border">All Timelines</a>
            </x-slot:actions>
            <div class="d-flex flex-column gap-3">
                @forelse($siteTimelines as $phase)
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                            <span class="fw-semibold">{{ $phase['phase_name'] }}</span>
                            <span class="text-muted">
                                Approved: {{ $phase['approved_start_date'] }} – {{ $phase['approved_end_date'] }}
                                @if($phase['delay_days'] > 0)
                                    <span class="text-danger fw-semibold ms-2">+{{ $phase['delay_days'] }}d delay</span>
                                @endif
                            </span>
                        </div>
                        <x-timeline-bar
                            :approvedLeft="$phase['approved_left']"
                            :approvedWidth="$phase['approved_width']"
                            :actualLeft="$phase['actual_left']"
                            :actualWidth="$phase['actual_width']"
                            :delayed="$phase['delay_days'] > 0"
                            :completed="$phase['status'] === 'completed'"
                        />
                    </div>
                @empty
                    <x-empty-state icon="bi-calendar3" title="No phases scheduled" description="Add phase timelines to monitor delays and variations." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>

{{-- Site Manager — primary field manager for this site --}}
<x-card title="Site Manager" subtitle="Primary manager responsible for day-to-day site operations." class="mb-4">
    @if($canAssignManager)
        @php $selectedAdditional = array_map('intval', (array) old('additional_manager_ids', $additionalSiteManagers->pluck('id')->all())); @endphp
        <form action="{{ route('sites.assign-manager', $site->id) }}" method="post">
            @csrf
            <div class="mb-3">
                <label for="assign_manager_id" class="form-label">Primary Site Manager</label>
                <select id="assign_manager_id" name="manager_id" class="form-select" data-od-select2>
                    <option value="">Unassigned</option>
                    @foreach($siteManagers as $manager)
                        <option value="{{ $manager->id }}" @selected((int) old('manager_id', $site->manager_id) === $manager->id)>{{ $manager->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">The primary manager is this site's main point of contact.</div>
            </div>
            <div class="mb-3">
                <div class="fw-semibold small mb-1">Additional Managers</div>
                <div class="text-muted mb-2" style="font-size: 0.78rem;">Checked managers also get full access to this site's operational modules.</div>
                <div class="row g-3">
                    @forelse($siteManagers as $manager)
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="form-check border rounded-3 p-3 h-100" style="background-color: var(--od-bg-subtle);">
                                <input class="form-check-input" type="checkbox" name="additional_manager_ids[]" value="{{ $manager->id }}" id="addl_mgr_{{ $manager->id }}" @checked(in_array($manager->id, $selectedAdditional, true))>
                                <label class="form-check-label w-100" for="addl_mgr_{{ $manager->id }}">
                                    <span class="fw-semibold d-block">{{ $manager->name }}</span>
                                    <span class="text-muted small">Site Manager</span>
                                </label>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <x-empty-state icon="bi-person-badge" title="No site managers" description="Create Site Manager accounts under Users &amp; Site Access first." />
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Saving...">
                    <i class="bi bi-check-lg"></i> Save Managers
                </button>
            </div>
        </form>
    @else
        <div class="d-flex flex-wrap gap-2">
            @if($site->manager_id)
                <span class="od-badge od-badge-primary d-inline-flex align-items-center gap-1">
                    <i class="bi bi-person-badge"></i> {{ $site['manager_name'] }} <span class="text-muted">· Primary</span>
                </span>
            @else
                <span class="text-muted small">No site manager assigned yet.</span>
            @endif
            @foreach($additionalSiteManagers as $manager)
                <span class="od-badge od-badge-neutral d-inline-flex align-items-center gap-1">
                    <i class="bi bi-person"></i> {{ $manager->name }}
                </span>
            @endforeach
        </div>
    @endif
</x-card>

{{-- Site Team — PMs & Architects assigned to this site --}}
<x-card title="Site Team" subtitle="{{ $canAssignTeam ? 'Assign Project Managers and Architects to this site.' : 'Personnel assigned to this site.' }}" class="mb-4">
    @if($canAssignTeam)
        <form action="{{ route('sites.team', $site->id) }}" method="post">
            @csrf
            @php $selectedTeam = old('user_ids', $siteTeam->pluck('id')->all()); @endphp
            <div class="row g-3">
                @forelse($teamUsers as $member)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="form-check border rounded-3 p-3 h-100" style="background-color: var(--od-bg-subtle);">
                            <input class="form-check-input" type="checkbox" name="user_ids[]" value="{{ $member->id }}" id="site_team_{{ $member->id }}" @checked(in_array($member->id, array_map('intval', (array) $selectedTeam), true))>
                            <label class="form-check-label w-100" for="site_team_{{ $member->id }}">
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
    @else
        <div class="d-flex flex-wrap gap-2">
            @forelse($siteTeam as $member)
                <span class="od-badge od-badge-neutral d-inline-flex align-items-center gap-1">
                    <i class="bi bi-person-badge"></i> {{ $member->name }} <span class="text-muted">· {{ $member->role }}</span>
                </span>
            @empty
                <span class="text-muted small">No team members assigned to this site yet.</span>
            @endforelse
        </div>
    @endif
</x-card>

{{-- Stage Schedule with Durations --}}
<x-card title="Stage Schedule & Duration Tracking" subtitle="Planned vs. actual stage timelines with delay alerts" class="mb-4">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle">
            <thead>
                <tr>
                    <th>Stage</th>
                    <th>Status</th>
                    <th>Progress</th>
                    <th>Planned Duration</th>
                    <th>Started</th>
                    <th>Planned End</th>
                    <th>Actual End</th>
                    <th class="text-end">Delay</th>
                </tr>
            </thead>
            <tbody>
                @foreach($siteStages as $stage)
                    <tr class="{{ $stage['is_overdue'] ? 'table-danger' : '' }}">
                        <td class="fw-semibold">{{ $stage['label'] }}</td>
                        <td><x-status-badge :status="$stage['status']" /></td>
                        <td class="tabular-nums">{{ $stage['progress'] }}%</td>
                        <td class="text-muted">{{ $stage['planned_duration_days'] ? $stage['planned_duration_days'].' days' : '—' }}</td>
                        <td class="text-nowrap">{{ $stage['started_at'] ?? '—' }}</td>
                        <td class="text-nowrap">{{ $stage['planned_end_date'] ?? '—' }}</td>
                        <td class="text-nowrap">{{ $stage['completed_at'] ?? '—' }}</td>
                        <td class="text-end">
                            @if($stage['is_overdue'])
                                <span class="badge bg-danger">+{{ $stage['delay_days'] }} days</span>
                                @if($stage['delay_reason'])
                                    <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($stage['delay_reason'], 50) }}</div>
                                @endif
                            @elseif($stage['delay_acknowledged_at'])
                                <span class="badge bg-warning text-dark">Acknowledged</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if(collect($siteStages)->contains('is_overdue', true))
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-0 mt-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>One or more stages are overdue. Please review and acknowledge delay reasons.</span>
        </div>
    @endif
</x-card>

{{-- Site Activities, Daily Progress & History --}}
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <x-card title="Recent Daily Progress Logs" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('daily-logs.index', ['site_id' => $site['id']]) }}" class="btn btn-sm btn-light border">All Site Logs</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($siteLogs as $log)
                    <a href="{{ route('daily-logs.show', $log['id']) }}" class="list-group-item list-group-item-action px-3 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-dark">{{ $log['title'] }}</span>
                            <span class="text-muted small">{{ $log['report_date'] }}</span>
                        </div>
                        <div class="text-secondary small mt-1">{{ $log['work_summary'] }}</div>
                        <div class="text-muted small mt-1">
                            Supervisor: {{ $log['supervisor_name'] }} &middot; {{ $log['worker_count'] }} workers &middot; {{ $log['attachments_count'] }} attachments
                        </div>
                    </a>
                @empty
                    <x-empty-state icon="bi-journal-x" title="No daily logs recorded" description="Submit the first daily progress log for this site." />
                @endforelse
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-5">
        <x-card title="Site Activity & Audit History" :noPadding="true">
            <div class="list-group list-group-flush small">
                @forelse($siteHistory as $event)
                    <div class="list-group-item px-3 py-3">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold text-dark">{{ $event['action'] }}</span>
                            <span class="text-muted">{{ $event['timestamp'] }}</span>
                        </div>
                        <div class="text-secondary mt-1">{{ $event['description'] }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">By {{ $event['actor'] }}</div>
                    </div>
                @empty
                    <x-empty-state icon="bi-clock-history" title="No activity history" description="Stage updates, logs, and request decisions appear here." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>
@php
    $lockedStageKeys = \App\Models\SiteStage::lockedStageKeys($site);
    $progressSites = [[
        'id' => $site->id,
        'code' => $site->code,
        'name' => $site->name,
        'stages' => $site->activeStages()->mapWithKeys(static function ($stage) use ($lockedStageKeys): array {
            return [
                $stage->stage => [
                    'status' => $stage->status,
                    'progress' => $stage->progress,
                    'label' => $stage->label,
                    'sequence_locked' => in_array($stage->stage, $lockedStageKeys, true)
                        && in_array($stage->status, ['not_started', 'on_hold'], true),
                ],
            ];
        })->all(),
    ]];
@endphp

<x-progress-update-modal :sites="$progressSites" :fixed-site-id="$site->id" modal-id="siteProgressModal" />
<x-stage-quick-modal modal-id="siteQuickModal" />
<x-delay-acknowledge-modal modal-id="siteDelayAckModal" />
@endsection
