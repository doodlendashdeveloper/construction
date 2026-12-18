@extends('layouts.app')

@section('title', 'Profile Settings')

@section('content')
<x-page-header
    pretitle="My Account"
    title="Profile Settings"
    subtitle="Manage your personal information, profile picture, and account password."
    :breadcrumbs="[['label' => 'Profile Settings']]"
/>

<div class="row g-3">
    {{-- Left Column: Account Summary (Self-Scoped, Non-Sensitive) --}}
    <div class="col-12 col-lg-4">
        <x-card title="Account Overview" class="mb-3">
            @php
                $hasAvatar = !empty($profile->avatar_url);
            @endphp
            <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                <div class="rounded-circle overflow-hidden d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 68px; height: 68px; background: linear-gradient(135deg, var(--od-primary), var(--od-purple)); color: #ffffff; box-shadow: 0 10px 24px rgba(79, 70, 229, 0.24);">
                    <img src="{{ $profile->avatar_url ?? '' }}" alt="Avatar Preview" class="w-100 h-100 object-fit-cover {{ $hasAvatar ? '' : 'd-none' }}" data-avatar-preview>
                    <span class="fw-bold fs-4 {{ $hasAvatar ? 'd-none' : '' }}" data-avatar-placeholder>
                        {{ collect(explode(' ', $profile['name']))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') }}
                    </span>
                </div>
                <div class="min-w-0">
                    <div class="fw-bold fs-6 text-truncate">{{ $profile['name'] }}</div>
                    <div class="text-muted small text-truncate">{{ $profile['title'] ?? $profile['role'] }}</div>
                    <div class="mt-1">
                        <span class="od-badge od-badge-primary">{{ $profile['role'] }}</span>
                    </div>
                </div>
            </div>

            <dl class="row small mb-0 gy-2">
                <dt class="col-5 text-muted">Employee ID</dt>
                <dd class="col-7 font-mono-code mb-0">{{ $profile['erp_user_id'] }}</dd>

                <dt class="col-5 text-muted">Email</dt>
                <dd class="col-7 text-truncate mb-0">{{ $profile['email'] }}</dd>

                <dt class="col-5 text-muted">Phone</dt>
                <dd class="col-7 mb-0">{{ $profile['phone'] ?? 'Not set' }}</dd>

                <dt class="col-5 text-muted">Department</dt>
                <dd class="col-7 mb-0">{{ $profile['department'] ?? 'Operations' }}</dd>

                <dt class="col-5 text-muted">Status</dt>
                <dd class="col-7 mb-0"><x-status-badge :status="$profile['status']" /></dd>
            </dl>
        </x-card>

        <x-card title="Assigned Scope" subtitle="Managed by your administrator">
            <div class="d-flex flex-wrap gap-1">
                @foreach($profile['sites'] as $siteLabel)
                    <span class="od-badge od-badge-neutral">{{ $siteLabel }}</span>
                @endforeach
            </div>
        </x-card>
    </div>

    {{-- Right Column: Profile Edit & Password Management --}}
    <div class="col-12 col-lg-8">
        <x-card title="Personal Information" subtitle="Update your display name, phone number, and profile picture." class="mb-3">
            <form action="{{ route('profile.update') }}" method="post" enctype="multipart/form-data" data-loading-form>
                @csrf
                @method('PUT')

                <div class="mb-3 pb-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold small">Profile Picture</div>
                        <div class="text-muted" style="font-size: 0.75rem;">JPG or PNG, max 2 MB</div>
                    </div>
                    <div>
                        <label for="profileAvatarInput" class="btn btn-sm btn-light border">
                            <i class="bi bi-camera"></i> Change Picture
                        </label>
                        <input id="profileAvatarInput" type="file" name="avatar" class="d-none @error('avatar') is-invalid @enderror" accept="image/jpeg,image/png" data-avatar-input>
                        @error('avatar')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="profile_name" class="form-label required">Full Name</label>
                        <input id="profile_name"
                               type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $profile['name']) }}"
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="profile_phone" class="form-label">Phone Number</label>
                        <input id="profile_phone"
                               type="tel"
                               name="phone"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $profile['phone'] ?? '') }}"
                               placeholder="+92 300 0000000">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="profile_email" class="form-label">Email Address</label>
                        <input id="profile_email" type="email" class="form-control" value="{{ $profile['email'] }}" disabled>
                        <div class="form-text">Email is managed by your administrator.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="profile_role" class="form-label">Role / Designation</label>
                        <input id="profile_role" type="text" class="form-control" value="{{ $profile['role'] }}" disabled>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-light border">Cancel</a>
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                </div>
            </form>
        </x-card>

        <x-card title="Password Management" subtitle="Change your account password. Minimum 8 characters required.">
            <form action="{{ route('profile.password') }}" method="post" data-loading-form>
                @csrf
                @method('PUT')

                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <label for="current_password" class="form-label required">Current Password</label>
                        <div class="input-group">
                            <input id="current_password"
                                   type="password"
                                   name="current_password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   autocomplete="current-password"
                                   required>
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="#current_password" aria-label="Toggle current password">
                                <i class="bi bi-eye"></i>
                            </button>
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="new_password" class="form-label required">New Password</label>
                        <div class="input-group">
                            <input id="new_password"
                                   type="password"
                                   name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password"
                                   minlength="8"
                                   required>
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="#new_password" aria-label="Toggle new password">
                                <i class="bi bi-eye"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="new_password_confirmation" class="form-label required">Confirm New Password</label>
                        <div class="input-group">
                            <input id="new_password_confirmation"
                                   type="password"
                                   name="password_confirmation"
                                   class="form-control"
                                   autocomplete="new-password"
                                   minlength="8"
                                   required>
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="#new_password_confirmation" aria-label="Toggle confirm password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary" data-loading-text="Updating Password...">
                        <i class="bi bi-shield-lock"></i> Update Password
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
