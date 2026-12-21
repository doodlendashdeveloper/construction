<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Setting::get('general.company_name', 'Construction') }}</title>

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('od_theme');
                var defaultTheme = @json(\App\Models\Setting::get('general.theme_mode', 'system'));
                if (savedTheme === 'dark' || savedTheme === 'light') {
                    document.documentElement.setAttribute('data-bs-theme', savedTheme);
                } else if (defaultTheme === 'dark' || defaultTheme === 'light') {
                    document.documentElement.setAttribute('data-bs-theme', defaultTheme);
                } else if (defaultTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-bs-theme', 'dark');
                }
            } catch (e) {
                // Ignore storage errors
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ \App\Support\ThemeAssets::fontsUrl() }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/design-system.css') }}?v={{ filemtime(public_path('assets/css/design-system.css')) }}" rel="stylesheet">
    @php
        $odCfg = \App\Models\Setting::map();
        $odCompany = (string) ($odCfg['general.company_name'] ?? 'Construction');
        $odCss = static function (string $value, string $fallback): string {
            $value = trim($value);
            return preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([^)]*\))$/', $value) === 1 ? $value : $fallback;
        };
        $odPrimary = $odCss((string) ($odCfg['theme.primary_color'] ?? ''), '#4f46e5');
        $odSecondary = $odCss((string) ($odCfg['theme.secondary_color'] ?? ''), '#7c3aed');
        $odSbFrom = $odCss((string) ($odCfg['theme.sidebar_from'] ?? ''), '#111a36');
        $odSbTo = $odCss((string) ($odCfg['theme.sidebar_to'] ?? ''), '#0b1220');
        $odSbText = $odCss((string) ($odCfg['theme.sidebar_text_color'] ?? ''), '#cbd5e1');
        $odDarkPrimary = $odCss((string) ($odCfg['theme.dark_primary_color'] ?? ''), '#818cf8');
        $odDarkSecondary = $odCss((string) ($odCfg['theme.dark_secondary_color'] ?? ''), '#a78bfa');
        $odDarkSbBg = $odCss((string) ($odCfg['theme.dark_sidebar_bg'] ?? ''), '#0d1526');
        $odDarkSbText = $odCss((string) ($odCfg['theme.dark_sidebar_text'] ?? ''), '#cbd5e1');
        $odDarkSurface = $odCss((string) ($odCfg['theme.dark_surface'] ?? ''), '#111a2e');
        $odShadow = $odCss((string) ($odCfg['theme.shadow_color'] ?? ''), 'rgba(32, 42, 68, 0.16)');
        $odHex = static function (string $hex): array {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
                $hex = '#4f46e5';
            }
            $hex = ltrim($hex, '#');
            return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        };
        $odShade = static function (array $c, float $factor): string {
            return sprintf('#%02x%02x%02x', (int) round($c[0] * $factor), (int) round($c[1] * $factor), (int) round($c[2] * $factor));
        };
        $odTint = static function (array $c): string {
            return sprintf('#%02x%02x%02x', (int) round(255 - (255 - $c[0]) * 0.1), (int) round(255 - (255 - $c[1]) * 0.1), (int) round(255 - (255 - $c[2]) * 0.1));
        };
        [$odPr, $odPg, $odPb] = $odHex($odPrimary);
        [$odSr, $odSg, $odSb] = $odHex($odSecondary);
        [$odDpr, $odDpg, $odDpb] = $odHex($odDarkPrimary);
        [$odDsr, $odDsg, $odDsb] = $odHex($odDarkSecondary);
    @endphp
    <style>
        :root {
            --od-primary: {{ $odPrimary }};
            --od-primary-hover: {{ $odShade([$odPr, $odPg, $odPb], 0.88) }};
            --od-primary-soft: {{ $odTint([$odPr, $odPg, $odPb]) }};
            --od-primary-rgb: {{ $odPr }}, {{ $odPg }}, {{ $odPb }};
            --od-secondary: {{ $odSecondary }};
            --od-secondary-soft: {{ $odTint([$odSr, $odSg, $odSb]) }};
            --od-bg-sidebar: linear-gradient(180deg, {{ $odSbFrom }} 0%, {{ $odSbTo }} 100%);
            --od-sidebar-text: {{ $odSbText }};
            --od-bg-input: #f8fafc;
            --od-bg-surface: #ffffff;
            --od-bg-subtle: #f8fafc;
            --od-bg-table-hover: #eef2ff;
            --od-text-main: #202a44;
            --od-text-secondary: #526078;
            --od-text-muted: #7b849a;
            --od-border: #e4e8f2;
            --od-border-strong: #d3d9e8;
        }
        [data-bs-theme="dark"] {
            --od-bg-sidebar: {{ $odDarkSbBg }};
            --od-sidebar-text: {{ $odDarkSbText }};
            --od-bg-surface: {{ $odDarkSurface }};
            --od-bg-input: #16213a;
            --od-bg-subtle: #0f172a;
            --od-bg-table-hover: #1b2740;
            --od-primary: {{ $odDarkPrimary }};
            --od-primary-hover: {{ $odShade([$odDpr, $odDpg, $odDpb], 1.15) }};
            --od-primary-soft: {{ $odTint([$odDpr, $odDpg, $odDpb]) }};
            --od-primary-rgb: {{ $odDpr }}, {{ $odDpg }}, {{ $odDpb }};
            --od-secondary: {{ $odDarkSecondary }};
            --od-secondary-soft: {{ $odTint([$odDsr, $odDsg, $odDsb]) }};
            --od-text-main: #f1f5fb;
            --od-text-secondary: #b6c0d6;
            --od-text-muted: #8b96ad;
            --od-border: #24314d;
            --od-border-strong: #344363;
        }
        .od-logo-dark { display: none; }
        [data-bs-theme="dark"] .od-logo-dark { display: inline-block; }
        [data-bs-theme="dark"] .od-logo-light { display: none; }
        :root {
            --od-font-sans: {!! \App\Support\ThemeAssets::fontStack() !!};
            --od-shadow-md: 0 18px 44px -14px {{ $odShadow }}, 0 6px 14px -6px rgba(2, 6, 23, 0.08);
            --od-shadow-sm: 0 8px 24px {{ $odShadow }}, 0 2px 6px rgba(2, 6, 23, 0.05);
        }
    </style>
    @if($odCfg['general.logo_path'] ?? null)
        <link rel="icon" href="{{ route('settings.asset', 'logo') }}">
    @endif
    @stack('styles')
</head>
<body>
<script>
    (function () {
        try {
            if (localStorage.getItem('od_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
                document.body.classList.add('od-sidebar-collapsed');
            }
        } catch (e) {
            // Ignore storage errors
        }
    })();
</script>

@php
    $odModule = match (true) {
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('projects.*') => 'projects',
        request()->routeIs('sites.*') => 'sites',
        request()->routeIs('daily-logs.*') => 'daily-logs',
        request()->routeIs('media.*') => 'media',
        request()->routeIs('stages.*') => 'stages',
        request()->routeIs('timelines.*') => 'timelines',
        request()->routeIs('requests.*') => 'requests',
        request()->routeIs('demands.*') => 'demands',
        request()->routeIs('utilizations.*') => 'utilizations',
        request()->routeIs('reports.*') => 'reports',
        request()->routeIs('approvals.*') => 'approvals',
        request()->routeIs('documents.*') => 'documents',
        request()->routeIs('users.*', 'profile.*', 'settings.*', 'roles.*', 'permissions.*') => 'access',
        default => 'app',
    };

    $odMobileMoreActive = request()->routeIs(
        'projects.*', 'media.*', 'stages.*', 'timelines.*',
        'demands.*', 'utilizations.*', 'reports.*', 'users.*', 'profile.*'
    );
@endphp

<div class="od-shell" data-module="{{ $odModule }}">
    {{-- Mobile Backdrop --}}
    <div id="odSidebarBackdrop" class="od-sidebar-backdrop"></div>

    {{-- Sidebar Navigation --}}
    <aside id="odSidebar" class="od-sidebar" aria-label="Primary Navigation">
        <div class="od-sidebar-brand">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center text-decoration-none overflow-hidden">
                @if($odCfg['general.logo_path'] ?? null)
                    @if($odCfg['general.dark_logo_path'] ?? null)
                        <img src="{{ route('settings.asset', 'logo') }}" alt="{{ $odCompany }}" class="od-logo-light" style="height: 34px; max-width: 120px; object-fit: contain;">
                        <img src="{{ route('settings.asset', 'dark') }}" alt="{{ $odCompany }}" class="od-logo-dark" style="height: 34px; max-width: 120px; object-fit: contain;">
                    @else
                        <img src="{{ route('settings.asset', 'logo') }}" alt="{{ $odCompany }}" style="height: 34px; max-width: 120px; object-fit: contain;">
                    @endif
                @else
                    <span class="od-brand-mark">{{ $odCfg['general.brand_mark'] ?? 'OD' }}</span>
                    <span class="od-brand-text">
                        <span class="od-brand-title">{{ $odCompany }}</span>
                        <span class="od-brand-subtitle">{{ $odCfg['general.tagline'] ?? 'Operations Suite' }}</span>
                    </span>
                @endif
            </a>
            <button type="button" id="odSidebarClose" class="btn btn-sm btn-light border d-lg-none p-1" aria-label="Close navigation">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        @php
            $navUser = auth()->user();
            $navCan = fn (string $module): bool => $navUser->canAccessModule($module);
            $siteOpsVisible = $navCan('projects.') || $navCan('sites.') || $navCan('daily-logs.') || $navCan('media.') || $navCan('documents.');
            $planningVisible = $navCan('stages.') || $navCan('timelines.') || $navCan('requests.');
            $analyticsVisible = $navCan('reports.') || $navCan('reports.progress') || $navCan('users.') || $navCan('settings.') || $navCan('roles.') || $navCan('permissions.');
        @endphp
        <nav class="od-sidebar-nav">
            <div class="od-nav-section">Overview</div>
            <a href="{{ route('dashboard') }}" class="od-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tone="primary" title="Dashboard">
                <span class="od-nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
                <span>{{ $navUser->isSiteManager() ? 'My Dashboard' : 'Dashboard' }}</span>
            </a>

            @if($siteOpsVisible)
                <div class="od-nav-section">Site Operations</div>
                @if($navCan('projects.'))
                    <a href="{{ route('projects.index') }}" class="od-nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" data-tone="indigo" title="Construction Projects">
                        <span class="od-nav-icon"><i class="bi bi-folder2-open"></i></span>
                        <span>Construction Projects</span>
                    </a>
                @endif
                @if($navCan('sites.'))
                    <a href="{{ route('sites.index') }}" class="od-nav-link {{ request()->routeIs('sites.*') ? 'active' : '' }}" data-tone="teal" title="Construction Sites">
                        <span class="od-nav-icon"><i class="bi bi-buildings"></i></span>
                        <span>Construction Sites</span>
                    </a>
                @endif
                @if($navCan('daily-logs.'))
                    <a href="{{ route('daily-logs.index') }}" class="od-nav-link {{ request()->routeIs('daily-logs.*') ? 'active' : '' }}" data-tone="cyan" title="Daily Progress Logs">
                        <span class="od-nav-icon"><i class="bi bi-journal-check"></i></span>
                        <span>Daily Progress Logs</span>
                    </a>
                @endif
                @if($navCan('media.'))
                    <a href="{{ route('media.index') }}" class="od-nav-link {{ request()->routeIs('media.*') ? 'active' : '' }}" data-tone="purple" title="Media Gallery">
                        <span class="od-nav-icon"><i class="bi bi-images"></i></span>
                        <span>Media Gallery</span>
                    </a>
                @endif
                @if($navCan('documents.'))
                    <a href="{{ route('documents.index') }}" class="od-nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}" data-tone="coral" title="Site Documents">
                        <span class="od-nav-icon"><i class="bi bi-file-earmark-text"></i></span>
                        <span>Site Documents</span>
                    </a>
                @endif
            @endif

            @if($planningVisible && ! $navUser->isSiteManager())
                <div class="od-nav-section">Planning &amp; Workflow</div>
                @if($navCan('stages.'))
                    <a href="{{ route('stages.index') }}" class="od-nav-link {{ request()->routeIs('stages.*') ? 'active' : '' }}" data-tone="violet" title="Construction Stages">
                        <span class="od-nav-icon"><i class="bi bi-diagram-3"></i></span>
                        <span>Construction Stages</span>
                    </a>
                @endif
                @if($navCan('timelines.'))
                    <a href="{{ route('timelines.index') }}" class="od-nav-link {{ request()->routeIs('timelines.*') ? 'active' : '' }}" data-tone="blue" title="Phase Timelines">
                        <span class="od-nav-icon"><i class="bi bi-calendar3-range"></i></span>
                        <span>Phase Timelines</span>
                    </a>
                @endif
                @if($navCan('requests.') && ! $navUser->isSiteManager())
                    <a href="{{ route('requests.index') }}" class="od-nav-link {{ request()->routeIs('requests.*') ? 'active' : '' }}" data-tone="amber" title="Site Requests">
                        <span class="od-nav-icon"><i class="bi bi-inbox-fill"></i></span>
                        <span>Site Requests</span>
                        @if(($pendingRequestsBadge ?? 0) > 0)
                            <span class="od-nav-badge">{{ $pendingRequestsBadge }}</span>
                        @endif
                    </a>
                @endif
            @endif

            <div class="od-nav-section">{{ $navUser->isSiteManager() ? 'My Work' : 'Money & Requests' }}</div>
            @if($navCan('demands.'))
                <a href="{{ route('demands.index') }}" class="od-nav-link {{ request()->routeIs('demands.*') ? 'active' : '' }}" data-tone="green" title="Demands">
                    <span class="od-nav-icon"><i class="bi bi-receipt-cutoff"></i></span>
                    <span>Demands</span>
                </a>
            @endif
            @if($navCan('utilizations.'))
                <a href="{{ route('utilizations.index') }}" class="od-nav-link {{ request()->routeIs('utilizations.*') ? 'active' : '' }}" data-tone="teal" title="Utilizations">
                    <span class="od-nav-icon"><i class="bi bi-clipboard2-data"></i></span>
                    <span>Utilizations</span>
                </a>
            @endif
            @if($navCan('requests.') && $navUser->isSiteManager())
                <a href="{{ route('requests.index') }}" class="od-nav-link {{ request()->routeIs('requests.*') ? 'active' : '' }}" data-tone="amber" title="Site Requests">
                    <span class="od-nav-icon"><i class="bi bi-inbox-fill"></i></span>
                    <span>Site Requests</span>
                    @if(($pendingRequestsBadge ?? 0) > 0)
                        <span class="od-nav-badge">{{ $pendingRequestsBadge }}</span>
                    @endif
                </a>
            @endif

            @if($navCan('approvals.'))
                <div class="od-nav-section">Approvals</div>
                @if($navUser->canApproveOperationally())
                    <a href="{{ route('approvals.index') }}" class="od-nav-link {{ request()->routeIs('approvals.index') ? 'active' : '' }}" data-tone="amber" title="Approval Queue">
                        <span class="od-nav-icon"><i class="bi bi-check2-square"></i></span>
                        <span>Approval Queue</span>
                        @if(($pendingApprovalsBadge ?? 0) > 0)
                            <span class="od-nav-badge">{{ $pendingApprovalsBadge }}</span>
                        @endif
                    </a>
                @endif
                <a href="{{ route('approvals.history') }}" class="od-nav-link {{ request()->routeIs('approvals.history') ? 'active' : '' }}" data-tone="coral" title="Approval History">
                    <span class="od-nav-icon"><i class="bi bi-clock-history"></i></span>
                    <span>Approval History</span>
                </a>
            @endif

            @if($analyticsVisible && ! $navUser->isSiteManager())
                <div class="od-nav-section">Analytics &amp; Access</div>
                @if($navCan('reports.'))
                    <a href="{{ route('reports.index') }}" class="od-nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}" data-tone="cyan" title="Operational Reports">
                        <span class="od-nav-icon"><i class="bi bi-bar-chart-line"></i></span>
                        <span>Operational Reports</span>
                    </a>
                @endif
                @if($navCan('reports.daily') || $navCan('reports.'))
                    <a href="{{ route('reports.daily') }}" class="od-nav-link {{ request()->routeIs('reports.daily*') ? 'active' : '' }}" data-tone="teal" title="Daily Site Report">
                        <span class="od-nav-icon"><i class="bi bi-calendar-check"></i></span>
                        <span>Daily Report</span>
                    </a>
                @endif
                @if($navCan('reports.progress'))
                    <a href="{{ route('reports.progress') }}" class="od-nav-link {{ request()->routeIs('reports.progress') ? 'active' : '' }}" data-tone="green" title="Stage Progress Report">
                        <span class="od-nav-icon"><i class="bi bi-graph-up-arrow"></i></span>
                        <span>Progress Report</span>
                    </a>
                @endif
                @if($navCan('users.'))
                    <a href="{{ route('users.index') }}" class="od-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" data-tone="indigo" title="Users & Site Access">
                        <span class="od-nav-icon"><i class="bi bi-people"></i></span>
                        <span>Users &amp; Site Access</span>
                    </a>
                @endif
                @if($navCan('settings.'))
                    <a href="{{ route('settings.index') }}" class="od-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" data-tone="purple" title="System Settings">
                        <span class="od-nav-icon"><i class="bi bi-sliders"></i></span>
                        <span>System Settings</span>
                    </a>
                @endif
                @if($navCan('roles.'))
                    <a href="{{ route('roles.index') }}" class="od-nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}" data-tone="green" title="Roles & Permissions">
                        <span class="od-nav-icon"><i class="bi bi-person-badge"></i></span>
                        <span>Roles &amp; Permissions</span>
                    </a>
                @endif
                @if($navCan('permissions.'))
                    <a href="{{ route('permissions.index') }}" class="od-nav-link {{ request()->routeIs('permissions.*') ? 'active' : '' }}" data-tone="teal" title="Permission Catalogue">
                        <span class="od-nav-icon"><i class="bi bi-key"></i></span>
                        <span>Permission Catalogue</span>
                    </a>
                @endif
            @endif
        </nav>

        <div class="od-sidebar-footer d-flex align-items-center justify-content-between">
            <span class="od-sidebar-footer-text">{{ $odCfg['general.tagline'] ?? 'Operations Suite' }}</span>
            <span class="font-mono-code">v1.0</span>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="od-main">
        <header class="od-topbar">
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <button type="button" id="odSidebarToggle" class="od-icon-btn d-lg-none" aria-label="Open navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <span class="od-topbar-brand d-sm-none">
                    <span class="od-topbar-brand-mark">{{ $odCfg['general.brand_mark'] ?? 'OD' }}</span>
                    <span class="od-topbar-brand-text">{{ $odCompany }}</span>
                </span>
                <button type="button" id="odSidebarMiniToggle" class="od-icon-btn d-none d-lg-inline-flex" aria-label="Toggle compact sidebar" title="Toggle sidebar">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
                @if(! $navUser->isSiteManager())
                    <form class="od-topbar-search d-none d-sm-block ms-1" role="search" action="{{ route('search') }}" method="get">
                        <i class="bi bi-search"></i>
                        <input type="search" name="q" class="form-control" placeholder="Search sites, demands, requests..." aria-label="Global search">
                    </form>
                @endif
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($navUser->canSubmitDailyLogs())
                    <a href="{{ route('daily-logs.create') }}" class="btn btn-primary btn-sm d-none d-md-inline-flex">
                        <i class="bi bi-plus-lg"></i>
                        <span>Log Daily Progress</span>
                    </a>
                @endif

                {{-- Light / Dark Theme Toggle --}}
                <button type="button" id="odThemeToggle" class="od-icon-btn" aria-label="Toggle color theme" title="Toggle light/dark mode">
                    <i class="bi bi-moon" data-theme-icon></i>
                </button>

                {{-- Notifications Dropdown --}}
                @php
                    $topbarNotifications = $topbarNotifications ?? collect();
                @endphp
                <div class="dropdown">
                    <button class="od-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        @if($topbarNotifications->isNotEmpty())
                            <span class="od-notif-dot"></span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border p-0" style="width: 340px;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-semibold small">Notifications</span>
                            @if($topbarNotifications->isNotEmpty())
                                <span class="od-badge od-badge-primary">{{ $topbarNotifications->count() }} New</span>
                            @endif
                        </div>
                        @forelse($topbarNotifications as $notification)
                            <a href="{{ $notification['url'] }}" class="list-group-item list-group-item-action py-2 px-3">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="od-badge od-badge-{{ $notification['tone'] === 'danger' ? 'danger' : ($notification['tone'] === 'warning' ? 'warning' : 'info') }} mt-1" style="font-size:0.625rem;">{{ strtoupper($notification['tone']) }}</span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate">{{ $notification['title'] }}</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $notification['text'] }}</div>
                                    </div>
                                    @if(! empty($notification['action']))
                                        <span class="ms-auto text-nowrap small fw-semibold text-primary" style="font-size: 0.72rem;">{{ $notification['action'] }} <i class="bi bi-chevron-right"></i></span>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="px-3 py-4 text-center text-muted small">
                                <i class="bi bi-bell-slash d-block mb-1" style="font-size: 1.25rem;"></i>
                                You're all caught up — no pending alerts.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- User Profile Menu --}}
                @php
                    $topbarUser = auth()->user();
                    $topbarInitials = collect(explode(' ', trim($topbarUser?->name ?? 'U')))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="dropdown">
                    <button class="od-profile-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if(!empty($topbarUser?->avatar_url))
                            <img src="{{ $topbarUser->avatar_url }}" alt="{{ $topbarUser->name }}" class="rounded-circle" style="width: 28px; height: 28px; object-fit: cover;">
                        @else
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.72rem;">
                                {{ $topbarInitials }}
                            </span>
                        @endif
                        <span class="d-none d-md-inline text-start lh-1">
                            <span class="d-block fw-semibold text-truncate" style="font-size: 0.8rem; max-width: 140px;">{{ $topbarUser?->name ?? 'Account' }}</span>
                            <span class="d-block text-muted" style="font-size: 0.6875rem;">{{ $topbarUser?->role ?? '' }}</span>
                        </span>
                        <i class="bi bi-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border small">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold">{{ $topbarUser?->name }}</div>
                            <div class="text-muted">{{ $topbarUser?->email }}</div>
                            @if($topbarUser?->erp_user_id)
                                <div class="text-muted font-mono-code" style="font-size: 0.7rem;">{{ $topbarUser->erp_user_id }}</div>
                            @endif
                        </li>
                        <li><a class="dropdown-item py-2" href="{{ route('profile.show') }}"><i class="bi bi-person-gear me-2"></i>Profile Settings</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('users.index') }}"><i class="bi bi-shield-check me-2"></i>Site Access &amp; Roles</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph me-2"></i>Operational Reports</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="post" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="od-content">
            @php
                $flashError = collect([session('error')])->merge($errors->all())->filter()->implode(' ');
            @endphp
            @if(session('success') || $flashError)
                <div id="odFlashToasts"
                     @if(session('success')) data-success="{{ session('success') }}" @endif
                     @if($flashError) data-error="{{ $flashError }}" @endif
                     hidden></div>
            @endif
            @if(session('impersonator_name'))
                <div class="alert alert-warning d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 py-2 mb-3">
                    <div class="d-flex align-items-center gap-2 small">
                        <i class="bi bi-person-badge fs-5"></i>
                        <span>
                            Viewing as <strong>{{ auth()->user()->name }}</strong>
                            <span class="text-muted">({{ auth()->user()->role }})</span>
                            &mdash; impersonated by {{ session('impersonator_name') }}
                        </span>
                    </div>
                    <form method="post" action="{{ route('impersonation.leave') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-dark text-nowrap">
                            <i class="bi bi-arrow-counterclockwise"></i> Return to {{ session('impersonator_name') }}
                        </button>
                    </form>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="od-footer">
            <div>&copy; {{ date('Y') }} <strong>{{ $odCompany }}</strong> &middot; {{ $odCfg['general.tagline'] ?? 'Construction Operations Suite' }}</div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('reports.index') }}" class="text-decoration-none text-muted">Reports</a>
                <a href="{{ route('timelines.index') }}" class="text-decoration-none text-muted">Timelines</a>
                <span class="font-mono-code">Bootstrap 5.3</span>
            </div>
        </footer>
    </div>

    {{-- Mobile Bottom Navigation --}}
    <nav class="od-bottom-nav d-lg-none" aria-label="Mobile navigation">
        <span class="od-bottom-nav-thumb" aria-hidden="true"></span>
        <a href="{{ route('dashboard') }}" class="od-bottom-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
            <span class="od-bottom-nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
            <span class="od-bottom-nav-label">Home</span>
        </a>
        @if($navUser->isSiteManager())
            <a href="{{ route('demands.index') }}" class="od-bottom-nav-item {{ request()->routeIs('demands.*') ? 'active' : '' }}" @if(request()->routeIs('demands.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon"><i class="bi bi-receipt-cutoff"></i></span>
                <span class="od-bottom-nav-label">Demands</span>
            </a>
            <a href="{{ route('utilizations.index') }}" class="od-bottom-nav-item {{ request()->routeIs('utilizations.*') ? 'active' : '' }}" @if(request()->routeIs('utilizations.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon"><i class="bi bi-clipboard2-data"></i></span>
                <span class="od-bottom-nav-label">Utilizations</span>
            </a>
            <a href="{{ route('requests.index') }}" class="od-bottom-nav-item {{ request()->routeIs('requests.*') ? 'active' : '' }}" @if(request()->routeIs('requests.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon">
                    <i class="bi bi-inbox"></i>
                    @if(($pendingRequestsBadge ?? 0) > 0)
                        <span class="od-bottom-nav-badge">{{ $pendingRequestsBadge }}</span>
                    @endif
                </span>
                <span class="od-bottom-nav-label">Requests</span>
            </a>
            <a href="{{ route('daily-logs.index') }}" class="od-bottom-nav-item {{ request()->routeIs('daily-logs.*') ? 'active' : '' }}" @if(request()->routeIs('daily-logs.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon"><i class="bi bi-journal-check"></i></span>
                <span class="od-bottom-nav-label">Logs</span>
            </a>
        @else
            <a href="{{ route('sites.index') }}" class="od-bottom-nav-item {{ request()->routeIs('sites.*') ? 'active' : '' }}" @if(request()->routeIs('sites.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon"><i class="bi bi-buildings"></i></span>
                <span class="od-bottom-nav-label">Sites</span>
            </a>
            <a href="{{ route('daily-logs.index') }}" class="od-bottom-nav-item {{ request()->routeIs('daily-logs.*') ? 'active' : '' }}" @if(request()->routeIs('daily-logs.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon"><i class="bi bi-journal-check"></i></span>
                <span class="od-bottom-nav-label">Logs</span>
            </a>
            <a href="{{ route('requests.index') }}" class="od-bottom-nav-item {{ request()->routeIs('requests.*') ? 'active' : '' }}" @if(request()->routeIs('requests.*')) aria-current="page" @endif>
                <span class="od-bottom-nav-icon">
                    <i class="bi bi-inbox"></i>
                    @if(($pendingRequestsBadge ?? 0) > 0)
                        <span class="od-bottom-nav-badge">{{ $pendingRequestsBadge }}</span>
                    @endif
                </span>
                <span class="od-bottom-nav-label">Requests</span>
            </a>
        @endif
        <button type="button" class="od-bottom-nav-item {{ $odMobileMoreActive ? 'active' : '' }}" data-sidebar-open aria-controls="odSidebar" aria-expanded="false">
            <span class="od-bottom-nav-icon"><i class="bi bi-grid-3x3-gap"></i></span>
            <span class="od-bottom-nav-label">More</span>
        </button>
    </nav>

    {{-- Mobile quick-create FAB (Site Manager) --}}
    @if($navUser->isSiteManager())
        <div class="dropdown od-fab d-lg-none">
            <button type="button" class="od-fab-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Quick create">
                <i class="bi bi-plus-lg"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end od-fab-menu">
                <li><a class="dropdown-item" href="{{ route('demands.create') }}"><i class="bi bi-receipt-cutoff me-2"></i>New Demand</a></li>
                <li><a class="dropdown-item" href="{{ route('utilizations.create') }}"><i class="bi bi-clipboard2-data me-2"></i>New Utilization</a></li>
                <li><a class="dropdown-item" href="{{ route('requests.create') }}"><i class="bi bi-inbox me-2"></i>New Request</a></li>
            </ul>
        </div>
    @endif
</div>

{{-- Toast Container --}}
<div id="odToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;"></div>

{{-- Global Confirmation Modal --}}
<div class="modal fade" id="odConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content shadow">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="od-confirm-icon" data-confirm-icon>
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </span>
                    <h5 class="modal-title fw-bold fs-6 mb-0" data-confirm-title>Confirm Action</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-secondary" data-confirm-message>
                Are you sure you want to proceed?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" data-confirm-submit>Confirm</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script type="module" src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>
<script type="module" src="{{ asset('assets/js/charts.js') }}?v={{ filemtime(public_path('assets/js/charts.js')) }}"></script>
@stack('scripts')
</body>
</html>
