@extends('layouts.app')

@section('title', 'Edit Project — ' . $project['name'])

@section('content')
<x-page-header
    pretitle="Project Management"
    :title="'Edit ' . $project['name']"
    :subtitle="$project['code'] . ' · Update project details.'"
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => $project['code'], 'url' => route('projects.show', $project['id'])],
        ['label' => 'Edit']
    ]"
/>

<form action="{{ route('projects.update', $project['id']) }}" method="post" data-loading-form>
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Project Details" class="mb-3">
                <div class="od-form-section">
                    <h3>General Identification &amp; Location</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="proj_name" class="form-label">Project Name</label>
                        <input id="proj_name" type="text" name="name" class="form-control" value="{{ old('name', $project->getRawOriginal('name')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_client" class="form-label">Employer / Client</label>
                        <input id="proj_client" type="text" name="client" class="form-control" value="{{ old('client', $project->getRawOriginal('client')) }}">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_city" class="form-label">Project City</label>
                        <select id="proj_city" name="city" class="form-select">
                            <option value="">Select city...</option>
                            @foreach(['Lahore', 'Islamabad', 'Karachi', 'Rawalpindi', 'Multan'] as $city)
                                <option value="{{ $city }}" @selected(old('city', $project->getRawOriginal('city')) === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_area" class="form-label">Area</label>
                        <input id="proj_area" type="text" name="area" class="form-control" value="{{ old('area', $project->getRawOriginal('area')) }}" placeholder="e.g., 4.8 Acres">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_district" class="form-label">District</label>
                        <input id="proj_district" type="text" name="district" class="form-control" value="{{ old('district', $project->getRawOriginal('district')) }}" placeholder="District name">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_address" class="form-label">Project Address</label>
                        <input id="proj_address" type="text" name="address" class="form-control" value="{{ old('address', $project->getRawOriginal('address')) }}" placeholder="Street address">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_map" class="form-label">Google Map Location</label>
                        <input id="proj_map" type="url" name="location" class="form-control" value="{{ old('location', $project->getRawOriginal('location')) }}" placeholder="https://maps.google.com/...">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_start" class="form-label">Start Date</label>
                        <input id="proj_start" type="date" name="start_date" class="form-control" value="{{ old('start_date', $project->getRawOriginal('start_date')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_end" class="form-label">End Date</label>
                        <input id="proj_end" type="date" name="end_date" class="form-control" value="{{ old('end_date', $project->getRawOriginal('end_date')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_department" class="form-label">Department Type</label>
                        <select id="proj_department" name="department" class="form-select">
                            <option value="">Select department...</option>
                            @foreach(\App\Models\Setting::list('projects.departments') as $value)
                                <option value="{{ $value }}" @selected(old('department', $project->getRawOriginal('department')) === $value)>{{ \Illuminate\Support\Str::headline($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_status" class="form-label">Project Status</label>
                        <select id="proj_status" name="status" class="form-select">
                            @foreach(\App\Models\Setting::list('projects.statuses') as $value)
                                <option value="{{ $value }}" @selected(old('status', $project->getRawOriginal('status')) === $value)>{{ \Illuminate\Support\Str::headline($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="proj_desc" class="form-label">Project Details</label>
                        <textarea id="proj_desc" name="description" rows="3" class="form-control" placeholder="Scope of work, structural highlights, and contract summary...">{{ old('description', $project->getRawOriginal('description')) }}</textarea>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Financial Details" class="mb-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="proj_budget" class="form-label">Approved Budget (PKR)</label>
                        <input id="proj_budget" type="number" step="any" min="0" name="budget" class="form-control tabular-nums" value="{{ old('budget', $project->getRawOriginal('budget')) }}">
                    </div>
                </div>
            </x-card>

            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Changes...">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="{{ route('projects.show', $project['id']) }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
