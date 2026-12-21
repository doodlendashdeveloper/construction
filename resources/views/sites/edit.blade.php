@extends('layouts.app')

@section('title', 'Edit Site — ' . $site['name'])

@section('content')
<x-page-header
    pretitle="Site Operations"
    :title="'Edit ' . $site['name']"
    :subtitle="$site['code'] . ' · ' . ($site['project_name'] ?? '') . ' — update site details and team assignments.'"
    :breadcrumbs="[
        ['label' => 'Sites', 'url' => route('sites.index')],
        ['label' => $site['code'], 'url' => route('sites.show', $site['id'])],
        ['label' => 'Edit']
    ]"
/>

<form action="{{ route('sites.update', $site['id']) }}" method="post">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Site Details" class="mb-3">
                <div class="od-form-section">
                    <h3>General Information</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="site_name" class="form-label required">Site Name</label>
                        <input id="site_name" type="text" name="name" class="form-control" value="{{ old('name', $site->getRawOriginal('name')) }}" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="site_city" class="form-label">City</label>
                        <select id="site_city" name="city" class="form-select" data-od-select2>
                            <option value="">Select city...</option>
                            @foreach(['Lahore', 'Islamabad', 'Karachi', 'Rawalpindi', 'Multan'] as $city)
                                <option value="{{ $city }}" @selected(old('city', $site->getRawOriginal('city')) === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="site_location" class="form-label">Location / Plot</label>
                        <input id="site_location" type="text" name="location" class="form-control" value="{{ old('location', $site->getRawOriginal('location')) }}" placeholder="Sector / Block / Landmark">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="site_start" class="form-label">Commencement Date</label>
                        <input id="site_start" type="date" name="start_date" class="form-control" value="{{ old('start_date', $site->getRawOriginal('start_date')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="site_status" class="form-label required">Site Status</label>
                        <select id="site_status" name="status" class="form-select" data-od-select2 required>
                            @foreach(\App\Models\Setting::list('sites.statuses') as $value)
                                <option value="{{ $value }}" @selected(old('status', $site->getRawOriginal('status')) === $value)>{{ \Illuminate\Support\Str::headline($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="site_priority" class="form-label">Priority</label>
                        <select id="site_priority" name="priority" class="form-select" data-od-select2>
                            @foreach(\App\Models\Setting::list('sites.priorities') as $value)
                                <option value="{{ $value }}" @selected(old('priority', $site->getRawOriginal('priority') ?? 'normal') === $value)>{{ \Illuminate\Support\Str::headline($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="site_desc" class="form-label">Description</label>
                        <textarea id="site_desc" name="description" rows="3" class="form-control" placeholder="Site scope, access notes, or special conditions...">{{ old('description', $site->getRawOriginal('description')) }}</textarea>
                    </div>
                </div>
            </x-card>

            <x-card title="Stage Durations (Days)" subtitle="Expected duration for each lifecycle stage. Leave blank to disable delay tracking." class="mb-3">
                <div class="row g-3">
                    @foreach($site->stages as $stage)
                        <div class="col-12 col-md-6">
                            <label for="stage_duration_{{ $stage->stage }}" class="form-label">{{ $stage->label }}</label>
                            <input id="stage_duration_{{ $stage->stage }}" type="number" name="stage_durations[{{ $stage->stage }}]" class="form-control" min="1" max="365" placeholder="Days"
                                   value="{{ old('stage_durations.'.$stage->stage, $stageDurations[$stage->stage] ?? '') }}">
                        </div>
                    @endforeach
                </div>
                <div class="form-text mt-2">
                    <i class="bi bi-info-circle"></i> When a stage is marked as in progress, the system will track elapsed days against this duration. If exceeded, a delay alert will appear.
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Site Team" class="mb-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="site_manager" class="form-label">Site Manager</label>
                        <select id="site_manager" name="manager_id" class="form-select" data-od-select2>
                            <option value="">Unassigned</option>
                            @foreach($users->where('role', 'Site Manager') as $user)
                                <option value="{{ $user->id }}" @selected((int) old('manager_id', $site->manager_id) === $user->id)>{{ $user->name }} ({{ $user->role }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="site_supervisor" class="form-label">Site Supervisor</label>
                        <select id="site_supervisor" name="supervisor_id" class="form-select" data-od-select2>
                            <option value="">Unassigned</option>
                            @foreach($users->where('role', 'Site Manager') as $user)
                                <option value="{{ $user->id }}" @selected((int) old('supervisor_id', $site->supervisor_id) === $user->id)>{{ $user->name }} ({{ $user->role }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-card>

            <x-card title="Assigned Team Members" subtitle="{{ auth()->user()->canAssignTeam() ? 'Project Managers, Architects and Site Managers' : 'Site Managers' }} granted access to this site." class="mb-3">
                @php $selectedAssignees = array_map('intval', (array) old('assignee_ids', $assigneeIds)); @endphp
                <div class="d-flex flex-column gap-2" style="max-height: 220px; overflow-y: auto;">
                    @forelse($assignableUsers as $user)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="assignee_ids[]" value="{{ $user->id }}" id="assignee_{{ $user->id }}" @checked(in_array($user->id, $selectedAssignees, true))>
                            <label class="form-check-label small" for="assignee_{{ $user->id }}">
                                {{ $user->name }} <span class="text-muted">({{ $user->role }})</span>
                            </label>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No assignable users found.</p>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Changes...">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="{{ route('sites.show', $site['id']) }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
