@extends('layouts.app')

@section('title', $role ? 'Edit Role' : 'New Role')

@section('content')
@php
    $isSystem = $role && in_array($role->name, \App\Support\SystemRoles::NAMES, true);
@endphp
<x-page-header
    pretitle="Analytics & Access"
    :title="$role ? 'Edit Role: '.$role->name : 'New Role'"
    subtitle="{{ $isSystem ? 'System roles keep their name but their permissions can be adjusted.' : 'Define a custom role and the modules and capabilities it grants.' }}"
    :breadcrumbs="[['label' => 'Roles & Permissions', 'href' => route('roles.index')], ['label' => $role ? 'Edit' : 'New']]"
/>

<x-card>
    <form method="POST" action="{{ $role ? route('roles.update', $role) : route('roles.store') }}">
        @csrf
        @if($role) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="role_name" class="form-label required">Role Name</label>
                <input type="text" id="role_name" name="name" class="form-control"
                       value="{{ old('name', $role?->name) }}" required maxlength="100"
                       @if($isSystem) readonly title="System role names cannot be changed" @endif>
                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @if($isSystem)
                    <div class="form-text">System role — name is locked.</div>
                @endif
            </div>
        </div>

        <hr class="my-4">

        <div class="row g-4">
            @foreach($permissions as $group => $perms)
                <div class="col-12 col-lg-6">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="fw-semibold mb-0 text-uppercase" style="font-size:0.75rem;letter-spacing:0.04em;">{{ $group }}</h6>
                        <button type="button" class="btn btn-link btn-sm p-0" style="font-size:0.75rem;"
                                onclick="this.closest('.col-12').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true)">All</button>
                    </div>
                    <div class="border rounded p-3" style="max-height:320px;overflow:auto;">
                        <div class="row g-2">
                            @foreach($perms as $permission)
                                <div class="col-12 col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]"
                                               value="{{ $permission->name }}" id="perm_{{ $permission->id }}"
                                               @checked(in_array($permission->name, old('permissions', $role?->permissions->pluck('name')->all() ?? [])))>
                                        <label class="form-check-label small" for="perm_{{ $permission->id }}">
                                            <span class="font-mono-code">{{ $permission->name }}</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $role ? 'Save Changes' : 'Create Role' }}
            </button>
            <a href="{{ route('roles.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-card>
@endsection
