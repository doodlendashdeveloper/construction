<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\SiteStage;
use App\Support\ThemeAssets;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    /**
     * Render the admin system settings page.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdministrator(), 403);

        return view('settings.index', [
            'settings' => Setting::map(),
            'stages' => SiteStage::configuredStages(),
            'stagePhases' => SiteStage::configuredPhases(),
        ]);
    }

    /**
     * Persist system settings (Administrator only).
     */
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'dark_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'placeholder' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'loader' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:4096'],
            'stages' => ['nullable', 'array', 'max:12'],
            'stages.*.key' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'stages.*.label' => ['nullable', 'string', 'max:120'],
            'stage_phases' => ['nullable', 'array', 'max:10'],
            'stage_phases.*.key' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'stage_phases.*.label' => ['nullable', 'string', 'max:120'],
            'stage_phases.*.gate' => ['nullable', 'boolean'],
            'stage_phases.*.stages' => ['nullable', 'array', 'max:15'],
            'stage_phases.*.stages.*.key' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'stage_phases.*.stages.*.label' => ['nullable', 'string', 'max:120'],
            'stage_phases.*.stages.*.requires' => ['nullable', 'array', 'max:5'],
            'stage_phases.*.stages.*.requires.*' => ['string', 'in:remarks'],
        ]);

        $s = $validated['settings'];
        $bool = static fn (string $key): bool => filter_var($s[$key] ?? false, FILTER_VALIDATE_BOOLEAN);

        // General & branding
        Setting::put('general.company_name', trim((string) ($s['general.company_name'] ?? 'Construction')) ?: 'Construction');
        Setting::put('general.brand_mark', trim((string) ($s['general.brand_mark'] ?? 'OD')) ?: 'OD');
        Setting::put('general.tagline', trim((string) ($s['general.tagline'] ?? 'Operations Suite')));

        $font = (string) ($s['general.font_family'] ?? 'Inter');
        Setting::put('general.font_family', array_key_exists($font, ThemeAssets::FONTS) ? $font : 'Inter');
        $mode = (string) ($s['general.theme_mode'] ?? 'system');
        Setting::put('general.theme_mode', in_array($mode, ['light', 'dark', 'system'], true) ? $mode : 'system');

        // Theme
        foreach (['primary_color', 'secondary_color', 'sidebar_from', 'sidebar_to', 'sidebar_text_color', 'shadow_color', 'loader_overlay_color'] as $key) {
            $value = trim((string) ($s["theme.$key"] ?? ''));
            if (str_starts_with($key, 'shadow') || str_starts_with($key, 'loader')) {
                if ($value !== '') {
                    Setting::put("theme.$key", $value);
                }
            } elseif (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                Setting::put("theme.$key", strtolower($value));
            }
        }

        // Dark theme
        foreach (['dark_primary_color', 'dark_secondary_color', 'dark_sidebar_bg', 'dark_sidebar_text', 'dark_surface'] as $key) {
            $value = strtolower(trim((string) ($s["theme.$key"] ?? '')));
            if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
                Setting::put("theme.$key", $value);
            }
        }

        // Maintenance mode
        Setting::put('maintenance.enabled', $bool('maintenance.enabled'));
        Setting::put('maintenance.message', trim((string) ($s['maintenance.message'] ?? '')) ?: (string) Setting::DEFAULTS['maintenance.message']);

        // List-based master data (one entry per line)
        foreach ([
            'requests.categories' => 'request_categories',
            'requests.priorities' => 'request_priorities',
            'demands.categories' => 'demand_categories',
            'projects.departments' => 'project_departments',
            'projects.statuses' => 'project_statuses',
            'sites.statuses' => 'site_statuses',
            'sites.priorities' => 'site_priorities',
        ] as $settingKey => $field) {
            $items = collect(preg_split('/\r\n|\r|\n/', (string) ($s[$field] ?? '')))
                ->map(fn (string $line): string => trim($line))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($items !== []) {
                Setting::put($settingKey, $items);
            }
        }

        // Construction lifecycle: grouped phases containing stages
        $phases = collect($validated['stage_phases'] ?? [])
            ->map(function (array $phase): ?array {
                $label = trim((string) ($phase['label'] ?? ''));
                $key = trim((string) ($phase['key'] ?? '')) ?: Str::slug($label, '_');

                if ($label === '' || $key === '') {
                    return null;
                }

                $stages = collect($phase['stages'] ?? [])
                    ->map(function (array $stage): ?array {
                        $stageLabel = trim((string) ($stage['label'] ?? ''));
                        $stageKey = trim((string) ($stage['key'] ?? '')) ?: Str::slug($stageLabel, '_');

                        if ($stageLabel === '' || $stageKey === '') {
                            return null;
                        }

                        return [
                            'key' => $stageKey,
                            'label' => $stageLabel,
                            'requires' => array_values(array_intersect(
                                (array) ($stage['requires'] ?? []),
                                ['remarks'],
                            )),
                        ];
                    })
                    ->filter()
                    ->unique('key')
                    ->values()
                    ->all();

                return $stages === [] ? null : [
                    'key' => $key,
                    'label' => $label,
                    'gate' => filter_var($phase['gate'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    'stages' => $stages,
                ];
            })
            ->filter()
            ->unique('key')
            ->values()
            ->all();

        if ($phases !== []) {
            Setting::put('stages.phases', $phases);
        }

        // Notification preferences & upload toggles (checkbox names contain literal dots)
        foreach (['email_alerts', 'pending_approval_alerts', 'daily_summary'] as $key) {
            Setting::put("notifications.$key", $bool("notifications.$key"));
        }
        foreach (['allow_photos', 'allow_videos', 'allow_pdfs'] as $key) {
            Setting::put("uploads.$key", $bool("uploads.$key"));
        }
        Setting::put('uploads.max_image_mb', max(1, min(100, (int) ($s['uploads.max_image_mb'] ?? 5))));
        Setting::put('uploads.max_video_mb', max(1, min(500, (int) ($s['uploads.max_video_mb'] ?? 25))));
        Setting::put('uploads.max_doc_mb', max(1, min(100, (int) ($s['uploads.max_doc_mb'] ?? 10))));
        Setting::put('uploads.max_files', max(1, min(50, (int) ($s['uploads.max_files'] ?? 10))));

        // Branding images: upload or removal per asset
        $imageFields = [
            'logo' => 'general.logo_path',
            'dark_logo' => 'general.dark_logo_path',
            'placeholder' => 'general.placeholder_path',
            'loader' => 'general.loader_path',
        ];

        foreach ($imageFields as $input => $settingKey) {
            if ($request->boolean("remove_$input")) {
                if ($old = Setting::get($settingKey)) {
                    Storage::disk('public')->delete($old);
                }
                Setting::put($settingKey, null);
            }
            if ($request->hasFile($input)) {
                if ($old = Setting::get($settingKey)) {
                    Storage::disk('public')->delete($old);
                }
                Setting::put($settingKey, $request->file($input)->store('settings', 'public'));
            }
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'System settings saved successfully.');
    }

    /**
     * Reset all theme settings (branding, colors, font, mode, images) to defaults.
     */
    public function resetTheme(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        // Delete uploaded branding assets from storage before clearing their paths
        foreach (['general.logo_path', 'general.dark_logo_path', 'general.placeholder_path', 'general.loader_path'] as $key) {
            if ($path = Setting::get($key)) {
                Storage::disk('public')->delete($path);
            }
        }

        Setting::query()
            ->where(function ($query): void {
                $query->where('key', 'like', 'theme.%')
                    ->orWhere('key', 'like', 'general.%');
            })
            ->delete();

        Setting::flush();

        return redirect()
            ->route('settings.index', ['tab' => 'theme'])
            ->with('success', 'Theme settings reset to defaults.');
    }

    /**
     * Serve a configured branding asset (logo, dark logo, placeholder, loader).
     */
    public function asset(string $type = 'logo'): StreamedResponse
    {
        $map = [
            'logo' => 'general.logo_path',
            'dark' => 'general.dark_logo_path',
            'placeholder' => 'general.placeholder_path',
            'loader' => 'general.loader_path',
        ];

        abort_unless(isset($map[$type]), 404);

        $path = Setting::get($map[$type]);
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }
}
