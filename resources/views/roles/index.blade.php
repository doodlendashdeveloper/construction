@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    title="Roles & Permissions"
    subtitle="Create custom roles and control exactly which modules and capabilities each role can use."
    :count="count($roles)"
    :breadcrumbs="[['label' => 'Roles & Permissions']]"
>
    <x-slot:actions>
        <a href="{{ route('permissions.index') }}" class="btn btn-light border">
            <i class="bi bi-key"></i> Permission Catalogue
        </a>
        <a href="{{ route('roles.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> New Role
        </a>
    </x-slot:actions>
</x-page-header>

@foreach($roles as $role)
    @php $isSystem = in_array($role->name, $systemRoles, true); @endphp
    <x-card class="mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <span class="od-stat-icon tone-indigo" style="width:38px;height:38px;font-size:1rem;flex-shrink:0;">
                    <i class="bi bi-shield-lock"></i>
                </span>
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-semibold">{{ $role->name }}</span>
                        @if($isSystem)
                            <span class="badge text-bg-secondary">System</span>
                        @endif
                    </div>
                    <div class="text-muted small">
                        {{ $role->users_count }} user(s) · {{ $role->permissions->count() }} permission(s)
                        @if($role->name === 'Administrator')
                            · <span class="text-success">full access</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="d-flex gap-1 flex-shrink-0">
                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-light border" title="Edit role">
                    <i class="bi bi-pencil"></i>
                </a>
                @if(! $isSystem)
                    <form action="{{ route('roles.destroy', $role) }}" method="post" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete role"
                                data-confirm="Delete role {{ $role->name }}? Users keep their access until reassigned."
                                data-confirm-title="Delete Role"
                                data-confirm-label="Delete Role"
                                data-confirm-tone="danger">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1 mt-3">
            @forelse($role->permissions->sortBy('name') as $permission)
                <span class="badge text-bg-light border font-mono-code" style="font-size:0.68rem;">{{ $permission->name }}</span>
            @empty
                <span class="text-muted small">No permissions assigned</span>
            @endforelse
        </div>
    </x-card>
@endforeach
@endsection
