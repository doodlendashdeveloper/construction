<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'group', 'value'];

    protected $casts = [
        'value' => 'json',
    ];

    /**
     * Default configuration used when no row exists in the settings table.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'general.company_name' => 'Construction',
        'general.brand_mark' => 'C',
        'general.tagline' => 'Operations Suite',
        'general.logo_path' => null,
        'general.dark_logo_path' => null,
        'general.placeholder_path' => null,
        'general.loader_path' => null,
        'general.font_family' => 'Inter',
        'general.theme_mode' => 'system',

        'theme.primary_color' => '#4f46e5',
        'theme.secondary_color' => '#7c3aed',
        'theme.sidebar_from' => '#111a36',
        'theme.sidebar_to' => '#0b1220',
        'theme.sidebar_text_color' => '#cbd5e1',
        'theme.shadow_color' => 'rgba(32, 42, 68, 0.16)',
        'theme.loader_overlay_color' => '#4f46e5',

        'theme.dark_primary_color' => '#818cf8',
        'theme.dark_secondary_color' => '#a78bfa',
        'theme.dark_sidebar_bg' => '#0d1526',
        'theme.dark_sidebar_text' => '#cbd5e1',
        'theme.dark_surface' => '#111a2e',

        'maintenance.enabled' => false,
        'maintenance.message' => 'The system is under scheduled maintenance. Please check back shortly.',

        'stages.phases' => SiteStage::PHASES,

        'requests.categories' => ['Equipment', 'Technical RFI', 'Safety', 'Manpower'],
        'requests.priorities' => ['low', 'medium', 'high', 'urgent'],

        'demands.categories' => ['Cement & Aggregates', 'Steel & Rebar', 'Finishing Materials', 'Equipment & Tools', 'Safety Equipment', 'Other'],

        'projects.departments' => ['government', 'semi-government', 'private'],
        'projects.statuses' => ['planned', 'active', 'on-hold', 'completed', 'cancelled'],
        'sites.statuses' => ['planned', 'active', 'on-hold', 'completed', 'cancelled'],
        'sites.priorities' => ['low', 'normal', 'high', 'urgent'],

        'notifications.email_alerts' => true,
        'notifications.pending_approval_alerts' => true,
        'notifications.daily_summary' => false,

        'uploads.allow_photos' => true,
        'uploads.allow_videos' => true,
        'uploads.allow_pdfs' => true,
        'uploads.max_image_mb' => 5,
        'uploads.max_video_mb' => 25,
        'uploads.max_doc_mb' => 10,
        'uploads.max_files' => 10,
    ];

    /**
     * Get a single setting value with a fallback default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $map = static::map();

        return $map[$key] ?? $default ?? (static::DEFAULTS[$key] ?? null);
    }

    /**
     * Persist a setting and refresh the cached map.
     */
    public static function put(string $key, mixed $value): void
    {
        $group = explode('.', $key, 2)[0] ?: 'general';

        static::updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => $value]
        );

        static::flush();
    }

    /**
     * All settings as a flat key => value map (cached per request via Laravel cache).
     *
     * @return array<string, mixed>
     */
    public static function map(): array
    {
        return Cache::rememberForever(static::cacheKey(), function (): array {
            $map = static::DEFAULTS;

            try {
                static::query()->get(['key', 'value'])->each(function (Setting $row) use (&$map): void {
                    $map[$row->key] = $row->value;
                });
            } catch (\Throwable) {
                // Settings table unavailable (e.g. unmigrated test DB) — fall back to defaults.
            }

            return $map;
        });
    }

    /**
     * Forget the cached settings map (call after bulk updates).
     */
    public static function flush(): void
    {
        Cache::forget(static::cacheKey());
    }

    /**
     * Cache key includes a hash of the defaults so code-level default
     * changes automatically invalidate previously cached maps.
     */
    private static function cacheKey(): string
    {
        return 'od.settings.map.'.md5((string) json_encode(static::DEFAULTS));
    }

    /**
     * Convenience: list-style setting guaranteed to be an array of strings.
     *
     * @return array<int, string>
     */
    public static function list(string $key): array
    {
        $value = static::get($key, []);

        return is_array($value) ? array_values(array_filter(array_map('strval', $value))) : [];
    }
}
