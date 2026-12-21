@extends('layouts.app')

@section('title', 'Users & Site Access')

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    title="Users & Site Access Control"
    subtitle="Manage product-specific roles and per-site access assignments for company personnel."
    :count="count($users)"
    :breadcrumbs="[['label' => 'Users & Access']]"
>
    <x-slot:actions>
        <button type="button" class="btn btn-light border" onclick="window.odToast('User sync will activate once the central API is connected.', 'primary')">
            <i class="bi bi-arrow-repeat"></i> Sync Users
        </button>
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> New User
        </a>
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#usersTable" searchPlaceholder="Search user name, email, role, assigned site..." :summary="count($users) . ' authorized users'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="role" aria-label="Filter by role">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role }}">{{ $role }}</option>
                @endforeach
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="usersTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Employee ID</th>
                    <th>Role</th>
                    <th>Assigned Sites</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr data-filter-row
                        data-role="{{ $user['role'] }}"
                        data-search="{{ $user['name'] }} {{ $user['email'] }} {{ $user['role'] }} {{ implode(' ', $user['sites']) }}">
                        <td>
                            @php
                                $userInitials = collect(explode(' ', trim($user['name'])))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
                            @endphp
                            <div class="d-flex align-items-center gap-3">
                                <span class="od-user-avatar">
                                    @if(!empty($user->avatar_url))
                                        <img src="{{ $user->avatar_url }}" alt="" class="w-100 h-100 object-fit-cover">
                                    @else
                                        {{ $userInitials }}
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <div class="fw-semibold">{{ $user['name'] }}</div>
                                    <div class="text-muted small">{{ $user['email'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="font-mono-code text-muted">{{ $user['erp_user_id'] }}</td>
                        <td><span class="od-badge od-badge-primary">{{ $user['role'] }}</span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($user['sites'] as $siteLabel)
                                    <span class="od-badge od-badge-neutral">{{ $siteLabel }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td><x-status-badge :status="$user['status']" /></td>
                        <td class="text-end od-actions-cell">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="{{ route('users.show', $user['id']) }}" class="btn btn-sm btn-light border" title="View User">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('users.edit', $user['id']) }}" class="btn btn-sm btn-light border" title="Edit User">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <a href="{{ route('users.edit', $user['id']) }}" class="btn btn-sm btn-light border" title="Assign Sites &amp; Permissions">
                                    <i class="bi bi-buildings"></i>
                                </a>
                                @if(auth()->user()->isAdministrator() && $user->id !== auth()->id())
                                    <form action="{{ route('users.impersonate', $user['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn btn-sm btn-light border"
                                                title="Sign in as {{ $user['name'] }}"
                                                data-confirm="Sign in as {{ $user['name'] }} ({{ $user['role'] }})? You will see the system exactly as they do."
                                                data-confirm-title="Impersonate User"
                                                data-confirm-label="Sign In As"
                                                data-confirm-tone="primary">
                                            <i class="bi bi-box-arrow-in-right"></i>
                                        </button>
                                    </form>
                                @endif
                                @if(empty($user['is_protected']) && empty($user['is_current']))
                                    <form action="{{ route('users.destroy', $user['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete User"
                                                data-confirm="Are you sure you want to delete {{ $user['name'] }} ({{ $user['email'] }})? This action will revoke their site access."
                                                data-confirm-title="Delete User Account"
                                                data-confirm-label="Delete User"
                                                data-confirm-tone="danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <button type="button"
                                            class="btn btn-sm btn-light border text-muted"
                                            disabled
                                            title="{{ !empty($user['is_current']) ? 'Cannot delete your own account' : 'Protected system account' }}">
                                        <i class="bi bi-shield-lock"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-people" title="No authorized users" description="User accounts will appear here once created." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="6">
                        <x-empty-state icon="bi-search" title="No matching users" description="Adjust your search or role filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>

@endsection
