@extends('layouts.app')

@section('title', $user['name'])

@section('content')
<x-page-header
    pretitle="User Access"
    :title="$user['name']"
    :subtitle="$user['erp_user_id'] . ' · ' . $user['email']"
    :breadcrumbs="[
        ['label' => 'Users & Access', 'url' => route('users.index')],
        ['label' => $user['name']]
    ]"
>
    <x-slot:actions>
        <x-status-badge :status="$user['status']" />
        @if(auth()->user()->isAdministrator() && $user['id'] !== auth()->id())
            <form action="{{ route('users.impersonate', $user['id']) }}" method="post" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-light border"
                        data-confirm="Sign in as {{ $user['name'] }} ({{ $user['role'] }})? You will see the system exactly as they do."
                        data-confirm-title="Impersonate User"
                        data-confirm-label="Sign In As"
                        data-confirm-tone="primary">
                    <i class="bi bi-box-arrow-in-right"></i> Sign In As
                </button>
            </form>
        @endif
        <a href="{{ route('users.edit', $user['id']) }}" class="btn btn-primary">
            <i class="bi bi-pencil-square"></i> Edit User
        </a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <x-card title="User Profile">
            @php
                $userInitials = collect(explode(' ', trim($user['name'])))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
            @endphp
            <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                <span class="od-user-avatar" style="width: 52px; height: 52px; border-radius: 16px; font-size: 1rem;">
                    @if(!empty($user->avatar_url))
                        <img src="{{ $user->avatar_url }}" alt="" class="w-100 h-100 object-fit-cover">
                    @else
                        {{ $userInitials }}
                    @endif
                </span>
                <div class="min-w-0">
                    <div class="fw-bold">{{ $user['name'] }}</div>
                    <div class="text-muted small">{{ $user['email'] }}</div>
                </div>
            </div>
            <dl class="row small mb-0 gy-2">
                <dt class="col-5 text-muted">Full Name</dt>
                <dd class="col-7 fw-semibold mb-0">{{ $user['name'] }}</dd>

                <dt class="col-5 text-muted">Employee ID</dt>
                <dd class="col-7 font-mono-code mb-0">{{ $user['erp_user_id'] }}</dd>

                <dt class="col-5 text-muted">Email</dt>
                <dd class="col-7 mb-0">{{ $user['email'] }}</dd>

                <dt class="col-5 text-muted">Phone</dt>
                <dd class="col-7 mb-0">{{ $user['phone'] ?? '—' }}</dd>

                <dt class="col-5 text-muted">Title</dt>
                <dd class="col-7 mb-0">{{ $user['title'] ?? '—' }}</dd>

                <dt class="col-5 text-muted">Department</dt>
                <dd class="col-7 mb-0">{{ $user['department'] ?? '—' }}</dd>

                <dt class="col-5 text-muted">Role</dt>
                <dd class="col-7 mb-0"><span class="od-badge od-badge-primary">{{ $user['role'] }}</span></dd>
            </dl>
        </x-card>
    </div>

    <div class="col-12 col-lg-7">
        <x-card title="Permissions & Site Assignments">
            <div class="mb-3 pb-3 border-bottom">
                <div class="fw-semibold small mb-2">Module Permissions</div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="od-badge {{ !empty($user['edit_permission']) ? 'od-badge-success' : 'od-badge-neutral' }}">
                        Edit: {{ !empty($user['edit_permission']) ? 'Enabled' : 'Disabled' }}
                    </span>
                    <span class="od-badge {{ !empty($user['delete_permission']) ? 'od-badge-success' : 'od-badge-neutral' }}">
                        Delete: {{ !empty($user['delete_permission']) ? 'Enabled' : 'Disabled' }}
                    </span>
                    @if(!empty($user['is_protected']))
                        <span class="od-badge od-badge-warning">Protected System Account</span>
                    @endif
                </div>
            </div>

            <div>
                <div class="fw-semibold small mb-2">Authorized Sites</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach($user['sites'] as $siteLabel)
                        <span class="od-badge od-badge-neutral">{{ $siteLabel }}</span>
                    @endforeach
                </div>
            </div>
        </x-card>
    </div>
</div>
@endsection
