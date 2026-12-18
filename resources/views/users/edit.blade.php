@extends('layouts.app')

@section('title', 'Edit User — ' . $user['name'])

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    :title="'Edit User: ' . $user['name']"
    subtitle="Update user profile details, role permissions, and project/site assignments."
    :breadcrumbs="[
        ['label' => 'Users & Access', 'url' => route('users.index')],
        ['label' => $user['name'], 'url' => route('users.show', $user['id'])],
        ['label' => 'Edit']
    ]"
>
    <x-slot:actions>
        <a href="{{ route('users.index') }}" class="btn btn-light border">
            <i class="bi bi-list-ul"></i> User List
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('users.update', $user['id']) }}" method="post" data-loading-form>
    @csrf
    @method('PUT')

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="User Details" subtitle="Managed by the system administrator." class="mb-3">
                <div class="od-form-section">
                    <h3>Identity &amp; Work Profile</h3>
                    <span class="font-mono-code small text-muted">{{ $user['erp_user_id'] }}</span>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="edit_name" class="form-label required">Full Name</label>
                        <input id="edit_name"
                               type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $user['name']) }}"
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="edit_email" class="form-label required">Email Address</label>
                        <input id="edit_email"
                               type="email"
                               name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $user['email']) }}"
                               required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="edit_phone" class="form-label">Phone</label>
                        <input id="edit_phone"
                               type="text"
                               name="phone"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $user['phone'] ?? '') }}">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="edit_title" class="form-label">Job Title</label>
                        <input id="edit_title"
                               type="text"
                               name="title"
                               class="form-control"
                               value="{{ old('title', $user['title'] ?? '') }}">
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="edit_department" class="form-label">Department</label>
                        <input id="edit_department"
                               type="text"
                               name="department"
                               class="form-control"
                               value="{{ old('department', $user['department'] ?? '') }}">
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Role, Status &amp; Permissions" class="mb-3">
                <div class="mb-3">
                    <label for="edit_role" class="form-label required">User's Role</label>
                    <select id="edit_role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                        @foreach($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', $user['role']) === $role)>{{ $role }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="edit_status" class="form-label required">Account Status</label>
                    <select id="edit_status" name="status" class="form-select" required>
                        <option value="active" @selected(old('status', $user['status']) === 'active')>Active</option>
                        <option value="suspended" @selected(old('status', $user['status']) === 'suspended')>Suspended</option>
                    </select>
                </div>

                <div class="border-top pt-3">
                    <div class="fw-semibold small mb-2">Edit &amp; Delete Permissions</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="edit_perm_edit" name="edit_permission" @checked(!empty($user['edit_permission']))>
                                <label class="form-check-label small" for="edit_perm_edit">Allow Edit</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="edit_perm_delete" name="delete_permission" @checked(!empty($user['delete_permission']))>
                                <label class="form-check-label small" for="edit_perm_delete">Allow Delete</label>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Assign Projects &amp; Sites" subtitle="Select multiple projects and authorized sites." class="mb-3" data-cascade-assignment>
                <div class="mb-3">
                    <label for="edit_project_ids" class="form-label">Projects</label>
                    <select id="edit_project_ids"
                            name="project_ids[]"
                            class="form-select"
                            multiple
                            placeholder="Select one or more projects..."
                            data-assign-projects-select>
                        @foreach($projects as $project)
                            <option value="{{ $project['id'] }}" @selected(in_array($project['id'], $user['project_ids'] ?? [], true))>
                                {{ $project['code'] }} — {{ $project['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit_site_ids" class="form-label">Authorized Sites</label>
                    <select id="edit_site_ids"
                            name="site_ids[]"
                            class="form-select"
                            multiple
                            placeholder="Select authorized sites..."
                            data-assign-sites-select>
                        @foreach($sites as $site)
                            <option value="{{ $site['id'] }}"
                                    data-project-id="{{ $site['project_id'] }}"
                                    @selected(in_array($site['id'], $user['site_ids'] ?? [], true))>
                                {{ $site['code'] }} — {{ $site['name'] }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Sites filter automatically based on selected projects.</div>
                </div>
            </x-card>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary" data-loading-text="Saving...">
                    <i class="bi bi-check-lg"></i> Save User Changes
                </button>
                <a href="{{ route('users.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
