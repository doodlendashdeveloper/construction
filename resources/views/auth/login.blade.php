@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
<div class="od-auth-split">
    {{-- Left Section: Company Branding (Desktop Split Panel) --}}
    <section class="od-auth-brand-panel d-none d-lg-flex flex-column justify-content-between">
        <div class="d-flex align-items-center gap-3 position-relative z-1">
            <span class="od-brand-mark" style="width: 44px; height: 44px; font-size: 1rem; border-radius: 14px;">OD</span>
            <div>
                <div class="fw-bold text-white fs-5 lh-sm">{{ \App\Models\Setting::get('general.company_name', 'Construction') }}</div>
                <div class="text-white-50 small text-uppercase" style="letter-spacing: 0.08em; font-size: 0.6875rem;">Enterprise Operations Suite</div>
            </div>
        </div>

        <div class="position-relative z-1 my-auto py-4">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3"
                 style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.18); font-size: 0.75rem; color: #e2e8f0;">
                <i class="bi bi-shield-check text-info"></i>
                <span>Construction Operations Portal</span>
            </div>
            <h1 class="display-6 fw-bold text-white mb-3" style="letter-spacing: -0.025em; line-height: 1.2;">
                Precision Control Across <br/> Every Construction Site
            </h1>
            <p class="mb-4" style="color: #cbd5e1; max-width: 460px; font-size: 0.9375rem;">
                Track 2D/3D design, BOQ, daily field logs, phase timelines, and site demands &amp; spending from a unified workspace.
            </p>

            {{-- Architectural / Structural Highlights --}}
            <div class="row g-3" style="max-width: 480px;">
                <div class="col-6">
                    <div class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.12);">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 mb-2" style="width: 38px; height: 38px; background: rgba(56, 189, 248, 0.16); color: #7dd3fc;">
                            <i class="bi bi-buildings"></i>
                        </span>
                        <div class="fw-semibold text-white small">Multi-Site Projects</div>
                        <div style="color: #94a3b8; font-size: 0.75rem;">Unified stage &amp; site oversight</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.12);">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 mb-2" style="width: 38px; height: 38px; background: rgba(245, 158, 11, 0.16); color: #fcd34d;">
                            <i class="bi bi-calendar3-range"></i>
                        </span>
                        <div class="fw-semibold text-white small">Schedule Variance</div>
                        <div style="color: #94a3b8; font-size: 0.75rem;">Approved vs. actual tracking</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between small position-relative z-1" style="color: #94a3b8;">
            <span>&copy; {{ date('Y') }} {{ \App\Models\Setting::get('general.company_name', 'Construction') }}</span>
            <span class="font-mono-code">v1.0</span>
        </div>
    </section>

    {{-- Right Section: Login Form --}}
    <section class="od-auth-form-panel d-flex flex-column justify-content-between">
        {{-- Compact Mobile Branding --}}
        <div class="d-flex d-lg-none align-items-center justify-content-between pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="od-brand-mark">OD</span>
                <div>
                    <div class="fw-bold lh-sm">{{ \App\Models\Setting::get('general.company_name', 'Construction') }}</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Operations Suite</div>
                </div>
            </div>
            <button type="button" id="odThemeToggle" class="od-icon-btn" aria-label="Toggle color theme" title="Toggle light/dark mode">
                <i class="bi bi-moon" data-theme-icon></i>
            </button>
        </div>

        <div class="d-none d-lg-flex justify-content-end">
            <button type="button" class="od-icon-btn" data-theme-toggle aria-label="Toggle color theme" title="Toggle light/dark mode">
                <i class="bi bi-moon" data-theme-icon></i>
            </button>
        </div>

        <div class="my-auto mx-auto w-100" style="max-width: 400px;">
            <div class="mb-4">
                <div class="od-page-pretitle">Account Access</div>
                <h2 class="h4 fw-bold mb-1">Welcome Back</h2>
                <p class="text-muted small mb-0">Sign in with your company credentials to continue.</p>
            </div>

            @php
                $flashError = collect([session('error')])->merge($errors->all())->filter()->implode(' ');
            @endphp
            @if($flashError)
                <div id="odFlashToasts" data-error="{{ $flashError }}" hidden></div>
            @endif

            <form action="{{ route('login.post') }}" method="post" data-loading-form>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label required">Work Email</label>
                    <input id="email"
                           type="email"
                           name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           placeholder="name@company.com"
                           autocomplete="username"
                           required
                           autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label required mb-0">Password</label>
                        <a href="#forgot-password"
                           class="small text-decoration-none fw-medium"
                           onclick="event.preventDefault(); window.odToast?.('Password resets are managed by your system administrator.', 'primary');">
                            Forgot password?
                        </a>
                    </div>
                    <input id="password"
                           type="password"
                           name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Enter your password"
                           autocomplete="current-password"
                           required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                        <label class="form-check-label small text-secondary" for="remember">Keep me signed in</label>
                    </div>
                    <span class="small text-muted">Company SSO</span>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 py-2" data-loading-text="Signing in...">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>Sign In to Workspace</span>
                </button>
            </form>
        </div>

        <div class="text-center text-muted small pt-4">
            Protected by Role &amp; Site-Level Access Control
        </div>
    </section>
</div>
@endsection
