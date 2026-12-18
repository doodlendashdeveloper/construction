@extends('layouts.app')

@section('title', 'Create New User')

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    title="Create New User"
    subtitle="Create an operational user account, assign role permissions, and scope access to projects and sites."
    :breadcrumbs="[
        ['label' => 'Users & Access', 'url' => route('users.index')],
        ['label' => 'New User']
    ]"
>
    <x-slot:actions>
        <a href="{{ route('users.index') }}" class="btn btn-light border">
            <i class="bi bi-list-ul"></i> User List
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('users.store') }}" method="post" enctype="multipart/form-data" data-loading-form>
    @csrf
    <div class="row g-3">
        {{-- Left Column: User Details & Other Details (Madni UserAdd Pattern) --}}
        <div class="col-12 col-lg-8">
            <x-card title="User Details" subtitle="Basic account credentials and profile information." class="mb-3">
                <div class="od-form-section">
                    <h3>Identity &amp; Credentials</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="fname" class="form-label required">First Name</label>
                        <input id="fname" type="text" name="fname" class="form-control" placeholder="First name" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="lname" class="form-label required">Last Name</label>
                        <input id="lname" type="text" name="lname" class="form-control" placeholder="Last name" required>
                    </div>
                    <div class="col-12">
                        <label for="email" class="form-label required">Email Address</label>
                        <input id="email" type="email" name="email" class="form-control" placeholder="name@company.com" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label required">Password</label>
                        <input id="password" type="password" name="password" class="form-control" minlength="8" placeholder="Minimum 8 characters" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label required">Confirm Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" placeholder="Re-enter password" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="email_verified" class="form-label required">Email Verified?</label>
                        <select id="email_verified" name="email_verified_at" class="form-select" required>
                            <option value="Yes" selected>Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="gender" class="form-label required">Gender</label>
                        <select id="gender" name="gender" class="form-select" required>
                            <option value="">Select gender...</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="others">Others</option>
                        </select>
                    </div>
                </div>

                <div class="od-form-section">
                    <h3>Work &amp; Contact Details</h3>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="job_title" class="form-label">Job Title</label>
                        <input id="job_title" type="text" name="title" class="form-control" placeholder="e.g., Senior Civil Engineer">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="department" class="form-label">Department</label>
                        <input id="department" type="text" name="department" class="form-control" placeholder="e.g., Field Operations">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="city" class="form-label">City</label>
                        <select id="city" name="city" class="form-select">
                            <option value="">Select city...</option>
                            <option value="Lahore">Lahore</option>
                            <option value="Islamabad">Islamabad</option>
                            <option value="Karachi">Karachi</option>
                            <option value="Rawalpindi">Rawalpindi</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="postal_code" class="form-label">Postal Code</label>
                        <input id="postal_code" type="text" name="postal_code" class="form-control" placeholder="ZIP / Postal code">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="phone" class="form-label">Phone</label>
                        <input id="phone" type="tel" name="phone" class="form-control" placeholder="0300-0000000">
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label">Street Address</label>
                        <textarea id="address" name="address" rows="2" class="form-control" placeholder="Street address"></textarea>
                    </div>
                    <div class="col-12">
                        <label for="about" class="form-label">About / Bio</label>
                        <textarea id="about" name="about" rows="2" class="form-control" placeholder="Optional notes or operational responsibilities..."></textarea>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Right Column: Avatar, Role & Permissions, Assign Projects & Sites --}}
        <div class="col-12 col-lg-4">
            <x-card title="Profile Picture" subtitle="JPG, JPEG, PNG" class="mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 border overflow-hidden d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 72px; height: 72px; background-color: var(--od-bg-subtle);">
                        <img src="" alt="User Avatar Preview" class="w-100 h-100 object-fit-cover d-none" data-avatar-preview>
                        <i class="bi bi-person-fill fs-2 text-muted" data-avatar-placeholder></i>
                    </div>
                    <div>
                        <label for="avatarFile" class="btn btn-sm btn-light border mb-1">
                            <i class="bi bi-upload"></i> Upload Avatar
                        </label>
                        <input id="avatarFile" type="file" name="img" class="d-none" accept="image/jpeg,image/png" data-avatar-input>
                        <div class="text-muted" style="font-size: 0.72rem;">Recommended square image (max 2 MB)</div>
                    </div>
                </div>
            </x-card>

            <x-card title="Role & Permissions" subtitle="Define role and edit/delete capabilities." class="mb-3">
                <div class="mb-3">
                    <label for="user_role" class="form-label required">User's Role</label>
                    <select id="user_role" name="role" class="form-select" required>
                        <option value="">Select role...</option>
                        @foreach($roles as $role)
                            <option value="{{ $role }}">{{ $role }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="border-top pt-3">
                    <div class="fw-semibold small mb-2">Edit & Delete Permissions</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="perm_edit" name="edit_permission">
                                <label class="form-check-label small" for="perm_edit">Allow Edit</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="perm_delete" name="delete_permission">
                                <label class="form-check-label small" for="perm_delete">Allow Delete</label>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Assign Projects Sites" subtitle="Select multiple projects and authorized sites." class="mb-3" data-cascade-assignment>
                <div class="mb-3">
                    <label for="create_project_ids" class="form-label required">Projects</label>
                    <select id="create_project_ids"
                            name="project_ids[]"
                            class="form-select"
                            multiple
                            placeholder="Select one or more projects..."
                            data-assign-projects-select>
                        @foreach($projects as $project)
                            <option value="{{ $project['id'] }}" selected>
                                {{ $project['code'] }} — {{ $project['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="create_site_ids" class="form-label required">Authorized Sites</label>
                    <select id="create_site_ids"
                            name="site_ids[]"
                            class="form-select"
                            multiple
                            placeholder="Select authorized sites..."
                            data-assign-sites-select>
                        @foreach($sites as $site)
                            <option value="{{ $site['id'] }}" data-project-id="{{ $site['project_id'] }}">
                                {{ $site['code'] }} — {{ $site['name'] }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Sites filter automatically based on selected projects.</div>
                </div>
            </x-card>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary" data-loading-text="Creating User...">
                    <i class="bi bi-person-check"></i> Create User
                </button>
                <a href="{{ route('users.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
