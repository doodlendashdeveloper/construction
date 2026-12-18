@extends('layouts.app')

@section('title', 'System Settings')

@section('content')
@php
    $cfg = $settings;
    $oldS = old('settings', []);
    $ov = static fn (string $key, mixed $default = null): mixed => $oldS[$key] ?? $default;
@endphp
<x-page-header
    pretitle="Administration"
    title="System Settings"
    subtitle="Branding, theme customization, construction stages, master data, notifications, upload limits, and maintenance mode. Changes apply system-wide without code edits."
    :breadcrumbs="[['label' => 'System Settings']]"
/>

<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-3">
        <div class="col-12 col-lg-3">
            <x-card :noPadding="true">
                <div class="list-group list-group-flush" id="settingsTabs" role="tablist">
                    <button type="button" class="list-group-item list-group-item-action active" data-bs-toggle="pill" data-bs-target="#tab-theme" role="tab">
                        <i class="bi bi-palette me-2"></i> Theme Settings
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="pill" data-bs-target="#tab-stages" role="tab">
                        <i class="bi bi-diagram-3 me-2"></i> Construction Stages
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="pill" data-bs-target="#tab-master" role="tab">
                        <i class="bi bi-list-ul me-2"></i> Categories &amp; Master Data
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="pill" data-bs-target="#tab-notifications" role="tab">
                        <i class="bi bi-bell me-2"></i> Notifications
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="pill" data-bs-target="#tab-uploads" role="tab">
                        <i class="bi bi-cloud-upload me-2"></i> Upload Limits
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="pill" data-bs-target="#tab-maintenance" role="tab">
                        <i class="bi bi-tools me-2"></i> Maintenance
                    </button>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-9">
            <div class="tab-content">

                {{-- Theme Settings --}}
                <div class="tab-pane fade show active" id="tab-theme" role="tabpanel">
                    <x-card title="Company & Branding" subtitle="Name, logo and typography shown across the application" class="mb-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="set_company_name" class="form-label">Company Name</label>
                                <input type="text" id="set_company_name" name="settings[general.company_name]" class="form-control" maxlength="120" value="{{ $ov('general.company_name', $cfg['general.company_name'] ?? 'Construction') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="set_brand_mark" class="form-label">Brand Mark (short label)</label>
                                <input type="text" id="set_brand_mark" name="settings[general.brand_mark]" class="form-control" maxlength="8" value="{{ $ov('general.brand_mark', $cfg['general.brand_mark'] ?? 'OD') }}">
                                <div class="form-text">Shown in the sidebar logo block when no image logo is uploaded.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="set_tagline" class="form-label">Tagline</label>
                                <input type="text" id="set_tagline" name="settings[general.tagline]" class="form-control" maxlength="120" value="{{ $ov('general.tagline', $cfg['general.tagline'] ?? 'Operations Suite') }}">
                            </div>
                        </div>
                    </x-card>

                    <x-card title="Appearance Preview" subtitle="How the brand block will look" class="mb-3">
                        <div class="d-flex align-items-center gap-3 p-3 rounded-4" style="background: linear-gradient(135deg, var(--od-bg-sidebar, #111a36), #0b1220);">
                            @if($cfg['general.logo_path'] ?? null)
                                <img src="{{ route('settings.asset', 'logo') }}" alt="Logo" style="height: 34px; max-width: 120px; object-fit: contain;">
                            @else
                                <span class="od-brand-mark" id="pvApMark">{{ $cfg['general.brand_mark'] ?? 'OD' }}</span>
                            @endif
                            <span>
                                <span class="d-block fw-bold" id="pvApName">{{ $cfg['general.company_name'] ?? 'Construction' }}</span>
                                <span class="d-block" id="pvApTagline" style="font-size: 0.72rem;">{{ $cfg['general.tagline'] ?? 'Operations Suite' }}</span>
                            </span>
                        </div>
                    </x-card>

                    <x-card title="Typography & Default Mode" subtitle="Font family and the color mode applied before a user toggles it" class="mb-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="set_font" class="form-label">Font Family</label>
                                <select id="set_font" name="settings[general.font_family]" class="form-select">
                                    @foreach(\App\Support\ThemeAssets::FONTS as $font => $param)
                                        <option value="{{ $font }}" style="font-family: '{{ $font }}', sans-serif" @selected($ov('general.font_family', $cfg['general.font_family'] ?? 'Inter') === $font)>{{ $font }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Applied to all pages after saving.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="set_theme_mode" class="form-label">Default Color Mode</label>
                                <select id="set_theme_mode" name="settings[general.theme_mode]" class="form-select">
                                    <option value="system" @selected($ov('general.theme_mode', $cfg['general.theme_mode'] ?? 'system') === 'system')>System (follow device)</option>
                                    <option value="light" @selected($ov('general.theme_mode', $cfg['general.theme_mode'] ?? 'system') === 'light')>Light</option>
                                    <option value="dark" @selected($ov('general.theme_mode', $cfg['general.theme_mode'] ?? 'system') === 'dark')>Dark</option>
                                </select>
                                <div class="form-text">Used when a user has not chosen a mode; manual toggles still take precedence.</div>
                            </div>
                        </div>
                    </x-card>

                    <x-card title="Light Theme" subtitle="Colors used in light mode (and as the base palette)" class="mb-3">
                        <div class="row g-3">
                            @foreach([
                                'primary_color' => 'Primary Color',
                                'secondary_color' => 'Secondary Color',
                                'sidebar_from' => 'Sidebar Top Color',
                                'sidebar_to' => 'Sidebar Bottom Color',
                                'sidebar_text_color' => 'Sidebar Text Color',
                            ] as $key => $label)
                                <div class="col-6 col-md-4">
                                    <label for="set_{{ $key }}" class="form-label">{{ $label }}</label>
                                    <input type="color" id="set_{{ $key }}" name="settings[theme.{{ $key }}]" class="form-control form-control-color w-100" value="{{ $ov('theme.'.$key, $cfg['theme.'.$key] ?? \App\Models\Setting::DEFAULTS['theme.'.$key] ?? '#000000') }}">
                                </div>
                            @endforeach
                        </div>
                    </x-card>

                    <x-card title="Dark Theme" subtitle="Overrides applied when dark mode is active" class="mb-3">
                        <div class="row g-3">
                            @foreach([
                                'dark_primary_color' => 'Dark Primary',
                                'dark_secondary_color' => 'Dark Secondary',
                                'dark_sidebar_bg' => 'Dark Sidebar Background',
                                'dark_sidebar_text' => 'Dark Sidebar Text',
                                'dark_surface' => 'Dark Surface',
                            ] as $key => $label)
                                <div class="col-6 col-md-4">
                                    <label for="set_{{ $key }}" class="form-label">{{ $label }}</label>
                                    <input type="color" id="set_{{ $key }}" name="settings[theme.{{ $key }}]" class="form-control form-control-color w-100" value="{{ $ov('theme.'.$key, $cfg['theme.'.$key] ?? \App\Models\Setting::DEFAULTS['theme.'.$key] ?? '#000000') }}">
                                </div>
                            @endforeach
                        </div>
                    </x-card>

                    <x-card title="Effects" subtitle="Shadows and overlay accents" class="mb-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="set_shadow" class="form-label">Shadow Color</label>
                                <div class="input-group">
                                    <input type="color" id="set_shadow_picker" class="form-control form-control-color" value="{{ \Illuminate\Support\Str::startsWith($cfg['theme.shadow_color'] ?? '', '#') ? $cfg['theme.shadow_color'] : '#202a44' }}" oninput="document.getElementById('set_shadow').value = this.value">
                                    <input type="text" id="set_shadow" name="settings[theme.shadow_color]" class="form-control font-mono-code" value="{{ $ov('theme.shadow_color', $cfg['theme.shadow_color'] ?? 'rgba(32, 42, 68, 0.16)') }}" placeholder="rgba(32, 42, 68, 0.16)">
                                </div>
                                <div class="form-text">CSS color or rgba() value used for card and panel shadows.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="set_overlay" class="form-label">Loader / Overlay Accent</label>
                                <div class="input-group">
                                    <input type="color" id="set_overlay_picker" class="form-control form-control-color" value="{{ \Illuminate\Support\Str::startsWith($cfg['theme.loader_overlay_color'] ?? '', '#') ? $cfg['theme.loader_overlay_color'] : '#4f46e5' }}" oninput="document.getElementById('set_overlay').value = this.value">
                                    <input type="text" id="set_overlay" name="settings[theme.loader_overlay_color]" class="form-control font-mono-code" value="{{ $ov('theme.loader_overlay_color', $cfg['theme.loader_overlay_color'] ?? '#4f46e5') }}" placeholder="#4f46e5">
                                </div>
                                <div class="form-text">Accent color for loading states and the maintenance screen.</div>
                            </div>
                        </div>
                    </x-card>

                    <x-card title="Live Realistic Preview" subtitle="How the application will look with these settings" class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small fw-bold text-uppercase" style="letter-spacing: 0.06em; color: var(--od-text-muted);">Admin Panel Interface</span>
                            <div class="od-preview-mode">
                                <button type="button" class="od-preview-mode-btn active" id="pvBtnLight" onclick="setOdPreviewMode('light')">
                                    <i class="bi bi-sun"></i> Light
                                </button>
                                <button type="button" class="od-preview-mode-btn" id="pvBtnDark" onclick="setOdPreviewMode('dark')">
                                    <i class="bi bi-moon"></i> Dark
                                </button>
                            </div>
                        </div>

                        <div class="od-preview-device" id="pvDevice">
                            {{-- Preview topbar --}}
                            <div class="od-preview-topbar" id="pvTopbar">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="od-brand-mark" id="pvMark" style="width: 22px; height: 22px; font-size: 0.6rem;">{{ $cfg['general.brand_mark'] ?? 'OD' }}</span>
                                    <img id="pvLogoImg" src="{{ $cfg['general.logo_path'] ?? null ? route('settings.asset', 'logo') : '' }}" alt="Logo" style="height: 20px; max-width: 90px; object-fit: contain; {{ ($cfg['general.logo_path'] ?? null) ? '' : 'display:none;' }}">
                                    <span class="fw-bold" id="pvAppName" style="font-size: 0.72rem;">{{ $cfg['general.company_name'] ?? 'Construction' }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-bell" style="font-size: 0.7rem;"></i>
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold" id="pvAvatar" style="width: 20px; height: 20px; font-size: 0.55rem; background: var(--od-primary);">A</span>
                                    <span style="font-size: 0.65rem; font-weight: 600;">Admin</span>
                                </div>
                            </div>

                            {{-- Preview body: sidebar + content --}}
                            <div class="od-preview-body">
                                <div class="od-preview-sidebar" id="pvSidebar">
                                    <div class="od-preview-menu active" id="pvMenuActive"><i class="bi bi-speedometer2"></i> Dashboard</div>
                                    <div class="od-preview-menu"><i class="bi bi-folder2-open"></i> Projects</div>
                                    <div class="od-preview-menu"><i class="bi bi-geo-alt"></i> Sites</div>
                                    <div class="od-preview-menu"><i class="bi bi-journal-text"></i> Daily Logs</div>
                                    <div class="od-preview-menu"><i class="bi bi-diagram-3"></i> Timelines</div>
                                    <div class="od-preview-menu"><i class="bi bi-box-seam"></i> Demands <span class="od-preview-badge" id="pvBadge" style="background: var(--od-secondary);">4</span></div>
                                    <div class="od-preview-menu"><i class="bi bi-check2-square"></i> Approvals</div>
                                </div>
                                <div class="od-preview-content" id="pvContent">
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <div class="od-preview-card" id="pvKpi1">
                                                <div class="od-preview-kpi-label">Active Sites</div>
                                                <div class="od-preview-kpi-value">12</div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="od-preview-card" id="pvKpi2">
                                                <div class="od-preview-kpi-label">Pending Approvals</div>
                                                <div class="od-preview-kpi-value" id="pvKpiAccent">7</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="od-preview-card">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="od-preview-table-title">Latest Daily Log</span>
                                            <span class="od-preview-pill" id="pvPill" style="background: var(--od-secondary);">Verified</span>
                                        </div>
                                        <div class="d-flex justify-content-between od-preview-table-row">
                                            <span>Block C — Foundation</span>
                                            <span class="fw-bold" id="pvPrice" style="color: var(--od-primary);">86 workers</span>
                                        </div>
                                    </div>
                                    <button type="button" class="od-preview-btn" id="pvBtn" style="background: var(--od-primary);">
                                        <i class="bi bi-plus-lg"></i> New Entry
                                    </button>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <x-card title="Branding Images" subtitle="Logo variants and placeholder imagery — PNG, JPG, WEBP or SVG, max 4 MB each">
                        <div class="row g-3">
                            @php
                                $assets = [
                                    'logo' => ['Logo (light mode)', 'general.logo_path', 'Shown in the sidebar and used as the browser favicon.'],
                                    'dark_logo' => ['Logo (dark mode)', 'general.dark_logo_path', 'Optional alternate logo shown when dark mode is active.'],
                                    'placeholder' => ['Placeholder Image', 'general.placeholder_path', 'Fallback image for media items without a preview (e.g. PDFs).'],
                                    'loader' => ['Loader / Splash Image', 'general.loader_path', 'Shown on the maintenance screen and available for loading states.'],
                                ];
                            @endphp
                            @foreach($assets as $input => [$label, $key, $hint])
                                <div class="col-12 col-md-6">
                                    <label for="asset_{{ $input }}" class="form-label">{{ $label }}</label>
                                    <input type="file" id="asset_{{ $input }}" name="{{ $input }}" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/gif">
                                    <div class="form-text">{{ $hint }}</div>
                                    @if($cfg[$key] ?? null)
                                        <div class="d-flex align-items-center gap-2 mt-2">
                                            <img src="{{ route('settings.asset', $input === 'dark_logo' ? 'dark' : ($input === 'placeholder' ? 'placeholder' : ($input === 'loader' ? 'loader' : 'logo'))) }}" alt="{{ $label }}" style="height: 34px; max-width: 140px; object-fit: contain; background: var(--od-bg-subtle); border-radius: 6px; padding: 2px 6px;">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remove_{{ $input }}" name="remove_{{ $input }}" value="1">
                                                <label class="form-check-label small text-danger" for="remove_{{ $input }}">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                </div>

                {{-- Stages --}}
                <div class="tab-pane fade" id="tab-stages" role="tabpanel">
                    <x-card title="Construction Lifecycle" subtitle="Ordered phases and their stages — auto-created for every site. Gated phases unlock only after earlier phases complete.">
                        <div id="phaseGroups">
                            @foreach($stagePhases as $phaseIndex => $phase)
                                <div class="border rounded p-3 mb-3 phase-group">
                                    <div class="row g-2 mb-2 align-items-center">
                                        <div class="col-4">
                                            <input type="text" name="stage_phases[{{ $phaseIndex }}][label]" class="form-control" placeholder="Phase label" value="{{ $phase['label'] }}" maxlength="120" required>
                                        </div>
                                        <div class="col-3">
                                            <input type="text" name="stage_phases[{{ $phaseIndex }}][key]" class="form-control font-mono-code" placeholder="phase_key" value="{{ $phase['key'] }}" maxlength="60">
                                        </div>
                                        <div class="col-3 form-check ms-2">
                                            <input type="checkbox" class="form-check-input" id="phase_gate_{{ $phaseIndex }}" name="stage_phases[{{ $phaseIndex }}][gate]" value="1" {{ ($phase['gate'] ?? true) ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="phase_gate_{{ $phaseIndex }}">Gate (requires earlier phases complete)</label>
                                        </div>
                                        <div class="col-2 text-end">
                                            <button type="button" class="btn btn-sm btn-light border text-danger" onclick="this.closest('.phase-group').remove()"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                    <div class="stage-rows ms-3">
                                        @foreach($phase['stages'] as $stageIndex => $stage)
                                            <div class="row g-2 mb-2 align-items-center stage-row">
                                                <div class="col-4">
                                                    <input type="text" name="stage_phases[{{ $phaseIndex }}][stages][{{ $stageIndex }}][label]" class="form-control" placeholder="Stage label" value="{{ $stage['label'] }}" maxlength="120" required>
                                                </div>
                                                <div class="col-3">
                                                    <input type="text" name="stage_phases[{{ $phaseIndex }}][stages][{{ $stageIndex }}][key]" class="form-control font-mono-code" placeholder="stage_key" value="{{ $stage['key'] }}" maxlength="60">
                                                </div>
                                                <div class="col-3 d-flex gap-3" style="font-size: 0.8rem;">
                                                    <div class="form-check">
                                                        <input type="checkbox" class="form-check-input" id="req_remarks_{{ $phaseIndex }}_{{ $stageIndex }}" name="stage_phases[{{ $phaseIndex }}][stages][{{ $stageIndex }}][requires][]" value="remarks" {{ in_array('remarks', $stage['requires'] ?? [], true) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="req_remarks_{{ $phaseIndex }}_{{ $stageIndex }}">Remarks</label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input type="checkbox" class="form-check-input" id="req_file_{{ $phaseIndex }}_{{ $stageIndex }}" name="stage_phases[{{ $phaseIndex }}][stages][{{ $stageIndex }}][requires][]" value="file" {{ in_array('file', $stage['requires'] ?? [], true) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="req_file_{{ $phaseIndex }}_{{ $stageIndex }}">File</label>
                                                    </div>
                                                </div>
                                                <div class="col-1 text-end">
                                                    <button type="button" class="btn btn-sm btn-light border text-danger" onclick="this.closest('.stage-row').remove()"><i class="bi bi-trash"></i></button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light border ms-3 add-stage-btn"><i class="bi bi-plus-lg"></i> Add Stage</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" id="addPhaseBtn"><i class="bi bi-plus-lg"></i> Add Phase</button>
                        <div class="form-text mt-2">
                            Keys identify stages in the database — keep existing keys unchanged for stages already in use. Renaming a label is safe; changing a key creates a new stage going forward. Required fields (Remarks/File) are enforced when a stage moves to Under Review, Approved, or Completed.
                        </div>
                    </x-card>
                </div>

                {{-- Master data --}}
                <div class="tab-pane fade" id="tab-master" role="tabpanel">
                    <x-card title="Request Settings" subtitle="Categories and priority levels for site requests" class="mb-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="set_req_cats" class="form-label">Request Categories</label>
                                <textarea id="set_req_cats" name="settings[request_categories]" class="form-control font-mono-code" rows="6" placeholder="One per line">{{ old('settings.request_categories', implode("\n", $cfg['requests.categories'] ?? [])) }}</textarea>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="set_req_prios" class="form-label">Priority Levels</label>
                                <textarea id="set_req_prios" name="settings[request_priorities]" class="form-control font-mono-code" rows="6" placeholder="One per line">{{ old('settings.request_priorities', implode("\n", $cfg['requests.priorities'] ?? [])) }}</textarea>
                            </div>
                        </div>
                    </x-card>

                    <x-card title="Demand & Project Master Data" subtitle="Demand item heads, departments and status lists" class="mb-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label for="set_demand_cats" class="form-label">Demand Item Heads</label>
                                <textarea id="set_demand_cats" name="settings[demand_categories]" class="form-control font-mono-code" rows="6">{{ old('settings.demand_categories', implode("\n", $cfg['demands.categories'] ?? [])) }}</textarea>
                                <div class="form-text">Suggested heads when adding demand line items.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="set_departments" class="form-label">Departments</label>
                                <textarea id="set_departments" name="settings[project_departments]" class="form-control font-mono-code" rows="6">{{ old('settings.project_departments', implode("\n", $cfg['projects.departments'] ?? [])) }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="set_proj_statuses" class="form-label">Project Statuses</label>
                                <textarea id="set_proj_statuses" name="settings[project_statuses]" class="form-control font-mono-code" rows="6">{{ old('settings.project_statuses', implode("\n", $cfg['projects.statuses'] ?? [])) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label for="set_site_statuses" class="form-label">Site Statuses</label>
                                <textarea id="set_site_statuses" name="settings[site_statuses]" class="form-control font-mono-code" rows="3">{{ old('settings.site_statuses', implode("\n", $cfg['sites.statuses'] ?? [])) }}</textarea>
                            </div>
                        </div>
                    </x-card>
                </div>

                {{-- Notifications --}}
                <div class="tab-pane fade" id="tab-notifications" role="tabpanel">
                    <x-card title="Notification Preferences" subtitle="Operational alert preferences for the workspace">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="notif_email" name="settings[notifications.email_alerts]" value="1" @checked($ov('notifications.email_alerts', $cfg['notifications.email_alerts'] ?? true))>
                            <label class="form-check-label" for="notif_email">Email alerts for operational events</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="notif_pending" name="settings[notifications.pending_approval_alerts]" value="1" @checked($ov('notifications.pending_approval_alerts', $cfg['notifications.pending_approval_alerts'] ?? true))>
                            <label class="form-check-label" for="notif_pending">Flag pending approvals on the dashboard</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="notif_summary" name="settings[notifications.daily_summary]" value="1" @checked($ov('notifications.daily_summary', $cfg['notifications.daily_summary'] ?? false))>
                            <label class="form-check-label" for="notif_summary">Daily operations summary</label>
                        </div>
                    </x-card>
                </div>

                {{-- Uploads --}}
                <div class="tab-pane fade" id="tab-uploads" role="tabpanel">
                    <x-card title="Upload Limits" subtitle="Allowed media types, per-type size caps and batch size for site documents">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="up_photos" name="settings[uploads.allow_photos]" value="1" @checked($ov('uploads.allow_photos', $cfg['uploads.allow_photos'] ?? true))>
                                    <label class="form-check-label" for="up_photos">Photos</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="up_videos" name="settings[uploads.allow_videos]" value="1" @checked($ov('uploads.allow_videos', $cfg['uploads.allow_videos'] ?? true))>
                                    <label class="form-check-label" for="up_videos">Videos</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="up_pdfs" name="settings[uploads.allow_pdfs]" value="1" @checked($ov('uploads.allow_pdfs', $cfg['uploads.allow_pdfs'] ?? true))>
                                    <label class="form-check-label" for="up_pdfs">PDF documents</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <label for="up_img" class="form-label">Image max (MB)</label>
                                <input type="number" id="up_img" name="settings[uploads.max_image_mb]" class="form-control" min="1" max="100" value="{{ $ov('uploads.max_image_mb', $cfg['uploads.max_image_mb'] ?? 5) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label for="up_vid" class="form-label">Video max (MB)</label>
                                <input type="number" id="up_vid" name="settings[uploads.max_video_mb]" class="form-control" min="1" max="500" value="{{ $ov('uploads.max_video_mb', $cfg['uploads.max_video_mb'] ?? 25) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label for="up_doc" class="form-label">Doc max (MB)</label>
                                <input type="number" id="up_doc" name="settings[uploads.max_doc_mb]" class="form-control" min="1" max="100" value="{{ $ov('uploads.max_doc_mb', $cfg['uploads.max_doc_mb'] ?? 10) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label for="up_files" class="form-label">Files per upload</label>
                                <input type="number" id="up_files" name="settings[uploads.max_files]" class="form-control" min="1" max="50" value="{{ $ov('uploads.max_files', $cfg['uploads.max_files'] ?? 10) }}">
                            </div>
                        </div>
                    </x-card>
                </div>

                {{-- Maintenance --}}
                <div class="tab-pane fade" id="tab-maintenance" role="tabpanel">
                    <x-card title="Maintenance Mode" subtitle="Temporarily restrict the workspace to administrators">
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="settings[maintenance.enabled]" value="0">
                            <input class="form-check-input" type="checkbox" id="maint_enabled" name="settings[maintenance.enabled]" value="1" @checked($ov('maintenance.enabled', $cfg['maintenance.enabled'] ?? false))>
                            <label class="form-check-label fw-semibold" for="maint_enabled">Enable maintenance mode</label>
                        </div>
                        <label for="maint_msg" class="form-label">Maintenance Message</label>
                        <textarea id="maint_msg" name="settings[maintenance.message]" class="form-control" rows="3" maxlength="500">{{ $ov('maintenance.message', $cfg['maintenance.message'] ?? '') }}</textarea>
                        <div class="alert alert-warning small mt-3 mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            While enabled, all non-administrator users see a maintenance screen. Guests can still reach the login page and administrators retain full access.
                        </div>
                    </x-card>
                </div>

            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('dashboard') }}" class="btn btn-light border">Cancel</a>
                <button type="submit" form="odResetThemeForm" class="btn btn-light border text-danger" onclick="return confirm('Reset ALL theme settings — company branding, colors, font, color mode and uploaded images — to defaults?');">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset Settings
                </button>
                <button type="submit" class="btn btn-primary" data-loading-text="Saving Settings...">
                    <i class="bi bi-check2-circle"></i> Save Settings
                </button>
            </div>
        </div>
    </div>
</form>

<form method="post" action="{{ route('settings.reset-theme') }}" id="odResetThemeForm">
    @csrf
</form>
@endsection

@push('styles')
<style>
    /* Live Realistic Preview (simplWebApp-style) */
    .od-preview-mode {
        display: flex;
        background: var(--od-bg-subtle);
        border: 1px solid var(--od-border);
        border-radius: 8px;
        padding: 2px;
        gap: 2px;
    }
    .od-preview-mode-btn {
        border: none;
        background: transparent;
        padding: 4px 12px;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 6px;
        color: var(--od-text-muted);
        cursor: pointer;
        transition: all 0.2s;
    }
    .od-preview-mode-btn.active {
        background: var(--od-bg-surface, #fff);
        color: var(--od-text-primary, #1e293b);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    }
    .od-preview-device {
        border: 1px solid var(--od-border);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
        transition: background-color 0.2s ease;
    }
    .od-preview-topbar {
        padding: 8px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.7rem;
        font-weight: 600;
        border-bottom: 1px solid var(--od-border);
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .od-preview-body {
        display: grid;
        grid-template-columns: 118px 1fr;
        min-height: 190px;
    }
    .od-preview-sidebar {
        padding: 10px 6px;
        display: flex;
        flex-direction: column;
        gap: 3px;
        font-size: 0.62rem;
        transition: background 0.2s ease, color 0.2s ease;
    }
    .od-preview-menu {
        padding: 5px 7px;
        border-radius: 6px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        opacity: 0.85;
    }
    .od-preview-menu i { font-size: 0.72rem; }
    .od-preview-menu.active {
        color: #fff;
        font-weight: 700;
        box-shadow: inset 2px 0 0 rgba(255, 255, 255, 0.5);
    }
    .od-preview-badge {
        margin-left: auto;
        font-size: 0.55rem;
        font-weight: 700;
        padding: 0.1rem 0.35rem;
        border-radius: 999px;
        color: #fff;
    }
    .od-preview-content {
        padding: 10px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        transition: background-color 0.2s ease;
    }
    .od-preview-card {
        padding: 8px;
        border-radius: 8px;
        border: 1px solid var(--od-preview-card-border, #e2e8f0);
        background: var(--od-preview-card-bg, #fff);
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .od-preview-kpi-label { font-size: 0.58rem; color: var(--od-preview-muted, #64748b); }
    .od-preview-kpi-value { font-size: 0.78rem; font-weight: 800; color: var(--od-preview-text, #1e293b); }
    .od-preview-table-title { font-size: 0.6rem; font-weight: 700; color: var(--od-preview-text, #1e293b); }
    .od-preview-table-row { font-size: 0.62rem; color: var(--od-preview-muted, #64748b); }
    .od-preview-pill {
        font-size: 0.55rem;
        font-weight: 700;
        padding: 0.12rem 0.45rem;
        border-radius: 999px;
        color: #fff;
    }
    .od-preview-btn {
        border: none;
        color: #fff;
        font-size: 0.65rem;
        font-weight: 600;
        border-radius: 6px;
        padding: 5px 0;
        width: 100%;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const nameInput = $('set_company_name');
    const markInput = $('set_brand_mark');
    const taglineInput = $('set_tagline');
    const fontSelect = $('set_font');

    // ---- Live Realistic Preview (simplWebApp-style) ----
    let previewMode = 'light';
    let uploadedLogo = null;
    let uploadedDarkLogo = null;
    const logoSrc = @json(($cfg['general.logo_path'] ?? null) ? route('settings.asset', 'logo') : null);
    const darkLogoSrc = @json(($cfg['general.dark_logo_path'] ?? null) ? route('settings.asset', 'dark') : null);

    window.setOdPreviewMode = function (mode) {
        previewMode = mode;
        $('pvBtnLight').classList.toggle('active', mode === 'light');
        $('pvBtnDark').classList.toggle('active', mode === 'dark');
        updateOdPreview();
    };

    function updateOdPreview() {
        const val = (id, fb) => ($(id) && $(id).value) || fb;
        const company = val('set_company_name', 'Construction');
        const mark = (val('set_brand_mark', 'OD') || 'OD').slice(0, 4);
        const font = val('set_font', 'Inter');
        const dark = previewMode === 'dark';

        const primary = dark ? val('set_dark_primary_color', '#818cf8') : val('set_primary_color', '#4f46e5');
        const secondary = dark ? val('set_dark_secondary_color', '#a78bfa') : val('set_secondary_color', '#7c3aed');
        const sidebarBg = dark
            ? val('set_dark_sidebar_bg', '#0d1526')
            : 'linear-gradient(180deg, ' + val('set_sidebar_from', '#111a36') + ' 0%, ' + val('set_sidebar_to', '#0b1220') + ' 100%)';
        const sidebarText = dark ? val('set_dark_sidebar_text', '#cbd5e1') : val('set_sidebar_text_color', '#cbd5e1');
        const surface = dark ? val('set_dark_surface', '#111a2e') : '#f8fafc';
        const topbarBg = dark ? surface : '#ffffff';
        const topbarColor = dark ? '#f4f4f2' : '#1e293b';
        const cardBg = dark ? '#1b2334' : '#ffffff';
        const cardBorder = dark ? 'rgba(255,255,255,0.08)' : '#e2e8f0';
        const cardText = dark ? '#e2e8f0' : '#1e293b';
        const cardMuted = dark ? '#94a3b8' : '#64748b';

        const dev = $('pvDevice');
        dev.querySelectorAll('.od-preview-card').forEach((c) => {
            c.style.background = cardBg;
            c.style.borderColor = cardBorder;
        });
        dev.querySelectorAll('.od-preview-kpi-value, .od-preview-table-title').forEach((c) => { c.style.color = cardText; });
        dev.querySelectorAll('.od-preview-kpi-label, .od-preview-table-row').forEach((c) => { c.style.color = cardMuted; });
        dev.style.fontFamily = "'" + font + "', sans-serif";

        $('pvTopbar').style.background = topbarBg;
        $('pvTopbar').style.color = topbarColor;
        $('pvSidebar').style.background = sidebarBg;
        $('pvSidebar').style.color = sidebarText;
        $('pvContent').style.background = surface;
        $('pvMenuActive').style.background = primary;
        $('pvAvatar').style.background = primary;
        $('pvBadge').style.background = secondary;
        $('pvPill').style.background = secondary;
        $('pvKpiAccent').style.color = primary;
        $('pvPrice').style.color = primary;
        $('pvBtn').style.background = primary;
        $('pvAppName').textContent = company;
        $('pvMark').textContent = mark;

        // Logo: prefer mode-specific upload, fall back to saved asset
        const logoForMode = dark
            ? (uploadedDarkLogo || darkLogoSrc || uploadedLogo || logoSrc)
            : (uploadedLogo || logoSrc);
        const logoImg = $('pvLogoImg');
        if (logoForMode) {
            logoImg.src = logoForMode;
            logoImg.style.display = '';
            $('pvMark').style.display = 'none';
        } else {
            logoImg.style.display = 'none';
            $('pvMark').style.display = '';
        }
    }

    // Appearance preview (General tab) live bindings
    const apNameEl = $('pvApName');
    const apTagEl = $('pvApTagline');
    const apMarkEl = $('pvApMark');
    if (apNameEl && nameInput) nameInput.addEventListener('input', () => { apNameEl.textContent = nameInput.value || 'Construction'; });
    if (apTagEl && taglineInput) taglineInput.addEventListener('input', () => { apTagEl.textContent = taglineInput.value || 'Operations Suite'; });
    if (apMarkEl && markInput) markInput.addEventListener('input', () => { apMarkEl.textContent = (markInput.value || 'OD').slice(0, 4); });

    // Activate tab from ?tab= query (used after theme reset)
    const tabParam = new URLSearchParams(window.location.search).get('tab');
    if (tabParam) {
        const tabBtn = document.querySelector('#settingsTabs [data-bs-target="#tab-' + tabParam + '"]');
        if (tabBtn && window.bootstrap) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
    }

    // Font picker: preview each family inside the dropdown and on the select itself
    if (fontSelect) {
        const applyFont = () => { fontSelect.style.fontFamily = "'" + fontSelect.value + "', sans-serif"; };
        fontSelect.addEventListener('change', applyFont);
        applyFont();
    }

    // Live preview refresh triggers
    ['set_company_name', 'set_brand_mark', 'set_tagline'].forEach((id) => {
        const el = $(id);
        if (el) el.addEventListener('input', updateOdPreview);
    });
    if (fontSelect) fontSelect.addEventListener('change', updateOdPreview);
    [
        'set_primary_color', 'set_secondary_color', 'set_sidebar_from', 'set_sidebar_to', 'set_sidebar_text_color',
        'set_dark_primary_color', 'set_dark_secondary_color', 'set_dark_sidebar_bg', 'set_dark_sidebar_text', 'set_dark_surface',
    ].forEach((id) => {
        const el = $(id);
        if (el) el.addEventListener('input', updateOdPreview);
    });

    // Unsaved logo uploads preview instantly
    const bindLogo = (inputId, setter) => {
        const input = $(inputId);
        if (input) input.addEventListener('change', (e) => {
            const [file] = e.target.files || [];
            if (file) {
                setter(URL.createObjectURL(file));
                updateOdPreview();
            }
        });
    };
    bindLogo('asset_logo', (url) => { uploadedLogo = url; });
    bindLogo('asset_dark_logo', (url) => { uploadedDarkLogo = url; });

    updateOdPreview();

    // Lifecycle phase + stage rows (grouped editor)
    const phaseContainer = document.getElementById('phaseGroups');
    let stageIndexCounter = 1000;

    const nextPhaseIndex = () => {
        const existing = phaseContainer?.querySelectorAll('.phase-group') || [];
        let max = -1;
        existing.forEach((group) => {
            const match = group.innerHTML.match(/stage_phases\[(\d+)\]/);
            if (match) {
                max = Math.max(max, parseInt(match[1], 10));
            }
        });
        return max + 1;
    };

    const stageRowHtml = (phaseIndex, stageIndex) =>
        '<div class="row g-2 mb-2 align-items-center stage-row">' +
            '<div class="col-4"><input type="text" name="stage_phases[' + phaseIndex + '][stages][' + stageIndex + '][label]" class="form-control" placeholder="Stage label" maxlength="120"></div>' +
            '<div class="col-3"><input type="text" name="stage_phases[' + phaseIndex + '][stages][' + stageIndex + '][key]" class="form-control font-mono-code" placeholder="stage_key" maxlength="60"></div>' +
            '<div class="col-3 d-flex gap-3" style="font-size: 0.8rem;">' +
                '<div class="form-check"><input type="checkbox" class="form-check-input" name="stage_phases[' + phaseIndex + '][stages][' + stageIndex + '][requires][]" value="remarks"><label class="form-check-label">Remarks</label></div>' +
                '<div class="form-check"><input type="checkbox" class="form-check-input" name="stage_phases[' + phaseIndex + '][stages][' + stageIndex + '][requires][]" value="file"><label class="form-check-label">File</label></div>' +
            '</div>' +
            '<div class="col-1 text-end"><button type="button" class="btn btn-sm btn-light border text-danger" onclick="this.closest(\'.stage-row\').remove()"><i class="bi bi-trash"></i></button></div>' +
        '</div>';

    const phaseGroupHtml = (phaseIndex) =>
        '<div class="border rounded p-3 mb-3 phase-group">' +
            '<div class="row g-2 mb-2 align-items-center">' +
                '<div class="col-4"><input type="text" name="stage_phases[' + phaseIndex + '][label]" class="form-control" placeholder="Phase label" maxlength="120"></div>' +
                '<div class="col-3"><input type="text" name="stage_phases[' + phaseIndex + '][key]" class="form-control font-mono-code" placeholder="phase_key" maxlength="60"></div>' +
                '<div class="col-3 form-check ms-2"><input type="checkbox" class="form-check-input" id="phase_gate_' + phaseIndex + '" name="stage_phases[' + phaseIndex + '][gate]" value="1" checked><label class="form-check-label small" for="phase_gate_' + phaseIndex + '">Gate (requires earlier phases complete)</label></div>' +
                '<div class="col-2 text-end"><button type="button" class="btn btn-sm btn-light border text-danger" onclick="this.closest(\'.phase-group\').remove()"><i class="bi bi-trash"></i></button></div>' +
            '</div>' +
            '<div class="stage-rows ms-3">' + stageRowHtml(phaseIndex, 0) + '</div>' +
            '<button type="button" class="btn btn-sm btn-light border ms-3 add-stage-btn"><i class="bi bi-plus-lg"></i> Add Stage</button>' +
        '</div>';

    if (phaseContainer) {
        phaseContainer.addEventListener('click', (event) => {
            const addStageBtn = event.target.closest('.add-stage-btn');
            if (addStageBtn) {
                const group = addStageBtn.closest('.phase-group');
                const phaseIndex = parseInt(group.innerHTML.match(/stage_phases\[(\d+)\]/)[1], 10);
                const rows = group.querySelector('.stage-rows');
                const div = document.createElement('div');
                div.innerHTML = stageRowHtml(phaseIndex, stageIndexCounter++);
                rows.appendChild(div.firstElementChild);
                return;
            }
        });

        document.getElementById('addPhaseBtn')?.addEventListener('click', () => {
            const div = document.createElement('div');
            div.innerHTML = phaseGroupHtml(nextPhaseIndex());
            phaseContainer.appendChild(div.firstElementChild);
        });
    }
})();
</script>
@endpush
