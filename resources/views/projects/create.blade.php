@extends('layouts.app')

@section('title', 'Create Construction Project')

@section('content')
<x-page-header
    pretitle="Project Management"
    title="Create Construction Project"
    subtitle="Register a construction project and define one or more operational sites."
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => 'Create Project']
    ]"
>
    <x-slot:actions>
        <a href="{{ route('projects.index') }}" class="btn btn-light border">
            <i class="bi bi-list-ul"></i> Project List
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('projects.store') }}" method="post" data-loading-form>
    @csrf
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            {{-- Section 1: Project Details --}}
            <x-card title="Project Details" class="mb-3">
                <div class="od-form-section">
                    <h3>General Identification &amp; Location</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="proj_name" class="form-label">Project Name</label>
                        <input id="proj_name" type="text" name="name" class="form-control" placeholder="e.g., Lahore Civic Complex">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_client" class="form-label">Employer / Client</label>
                        <input id="proj_client" type="text" name="client" class="form-control" placeholder="e.g., Punjab Infrastructure Authority">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_city" class="form-label">Project City</label>
                        <select id="proj_city" name="city" class="form-select">
                            <option value="">Select city...</option>
                            <option value="Lahore">Lahore</option>
                            <option value="Islamabad">Islamabad</option>
                            <option value="Karachi">Karachi</option>
                            <option value="Rawalpindi">Rawalpindi</option>
                            <option value="Multan">Multan</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_area" class="form-label">Area</label>
                        <input id="proj_area" type="text" name="area" class="form-control" placeholder="e.g., 4.8 Acres">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_district" class="form-label">District</label>
                        <input id="proj_district" type="text" name="district" class="form-control" placeholder="District name">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_address" class="form-label">Project Address</label>
                        <input id="proj_address" type="text" name="address" class="form-control" placeholder="Street address">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_map" class="form-label">Google Map Location</label>
                        <input id="proj_map" type="url" name="location" class="form-control" placeholder="https://maps.google.com/...">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_start" class="form-label">Start Date</label>
                        <input id="proj_start" type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_end" class="form-label">End Date</label>
                        <input id="proj_end" type="date" name="end_date" class="form-control">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_department" class="form-label">Department Type</label>
                        <select id="proj_department" name="department" class="form-select">
                            <option value="">Select department...</option>
                            @foreach(\App\Models\Setting::list('projects.departments') as $department)
                                <option value="{{ $department }}">{{ \Illuminate\Support\Str::headline($department) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_status" class="form-label">Project Status</label>
                        <select id="proj_status" name="status" class="form-select">
                            @foreach(\App\Models\Setting::list('projects.statuses') as $status)
                                <option value="{{ $status }}" @selected($status === 'active')>{{ \Illuminate\Support\Str::headline($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="proj_desc" class="form-label">Project Details</label>
                        <textarea id="proj_desc" name="description" rows="3" class="form-control" placeholder="Scope of work, structural highlights, and contract summary..."></textarea>
                    </div>
                </div>
            </x-card>

            {{-- Section 2: Project Sites (One Project -> Multiple Sites) --}}
            <x-card title="Project Sites" subtitle="Each project can contain multiple operational construction sites." class="mb-3">
                <x-slot:actions>
                    <button type="button" class="btn btn-sm btn-primary" data-add-site-row>
                        <i class="bi bi-plus-lg"></i> Add Site
                    </button>
                </x-slot:actions>
                <div class="d-flex flex-column gap-2" data-project-sites-list>
                    <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-site-row>
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Site Name</label>
                                <input type="text" name="sites[0][name]" class="form-control form-control-sm" placeholder="e.g., Site Alpha — Main Block">
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="form-label">Location / Plot</label>
                                <input type="text" name="sites[0][location]" class="form-control form-control-sm" placeholder="Sector / Block">
                            </div>
                            <div class="col-12 col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-site-row title="Remove site" disabled>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            {{-- Section 3: Financial Details --}}
            <x-card title="Financial Details" class="mb-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="proj_budget" class="form-label">Approved Budget (PKR)</label>
                        <input id="proj_budget" type="number" step="any" min="0" name="budget" class="form-control tabular-nums" placeholder="0.00">
                    </div>
                </div>
            </x-card>

            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Creating Project...">
                        <i class="bi bi-check-lg"></i> Create Project &amp; Sites
                    </button>
                    <a href="{{ route('projects.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
