<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SiteStage extends Model
{
    use HasFactory;

    /**
     * Default lifecycle: ordered phases, each containing ordered stages.
     * A stage may declare `requires` — info demanded on forward transitions
     * (under_review/approved/completed): currently 'remarks'.
     */
    public const PHASES = [
        ['key' => 'design', 'label' => 'Design & Engineering', 'gate' => false, 'stages' => [
            ['key' => '2d_design', 'label' => '2D Design', 'requires' => ['remarks']],
            ['key' => '3d_design', 'label' => '3D Design', 'requires' => ['remarks']],
        ]],
        ['key' => 'boq', 'label' => 'Cost Planning', 'gate' => true, 'stages' => [
            ['key' => 'boq', 'label' => 'Bill of Quantities (BOQ)', 'requires' => ['remarks']],
        ]],
        ['key' => 'ifc', 'label' => 'Issue for Construction', 'gate' => true, 'stages' => [
            ['key' => 'ifc', 'label' => 'IFC Documentation', 'requires' => ['remarks']],
        ]],
        ['key' => 'construction', 'label' => 'Construction Execution', 'gate' => true, 'stages' => [
            ['key' => 'dismantling', 'label' => 'Dismantling'],
            ['key' => 'mep_services', 'label' => 'Electrical, Plumbing & Mechanical'],
            ['key' => 'civil_flooring', 'label' => 'Civil Flooring'],
            ['key' => 'finishing', 'label' => 'Finishing'],
        ]],
        ['key' => 'signage', 'label' => 'Fit-Out & Branding', 'gate' => true, 'stages' => [
            ['key' => 'signage_branding', 'label' => 'Signage & Branding'],
        ]],
        ['key' => 'handover', 'label' => 'Commissioning & Handover', 'gate' => true, 'stages' => [
            ['key' => 'asbuilt', 'label' => 'As-Built Documentation', 'requires' => ['remarks']],
            ['key' => 'handover', 'label' => 'Handover', 'requires' => ['remarks']],
        ]],
    ];

    /**
     * Ordered phases configured in System Settings, each with its stages.
     * Falls back to the legacy flat `stages.items` list (wrapped in a single
     * ungated phase) and finally to PHASES.
     *
     * @return array<int, array{key: string, label: string, gate: bool, stages: array<int, array{key: string, label: string, requires: array<int, string>}>}>
     */
    public static function configuredPhases(): array
    {
        $phases = Setting::get('stages.phases', []);

        if (is_array($phases) && $phases !== []) {
            return static::normalizePhases($phases);
        }

        $items = Setting::get('stages.items', []);

        if (is_array($items) && $items !== []) {
            $stages = [];
            foreach ($items as $item) {
                if (is_array($item)) {
                    $label = trim((string) ($item['label'] ?? ''));
                    $key = trim((string) ($item['key'] ?? '')) ?: Str::slug($label, '_');
                } else {
                    $label = trim((string) $item);
                    $key = Str::slug($label, '_');
                }

                if ($label !== '' && $key !== '') {
                    $stages[] = ['key' => $key, 'label' => $label, 'requires' => []];
                }
            }

            if ($stages !== []) {
                return [['key' => 'custom', 'label' => 'Project Stages', 'gate' => false, 'stages' => $stages]];
            }
        }

        return static::PHASES;
    }

    /**
     * Flat ordered stage map derived from configured phases — kept for all
     * legacy callers that only need key => {label, order}.
     *
     * @return array<string, array{label: string, order: int, phase: string, requires: array<int, string>}>
     */
    public static function configuredStages(): array
    {
        $stages = [];
        $order = 1;

        foreach (static::configuredPhases() as $phase) {
            foreach ($phase['stages'] as $stage) {
                $stages[$stage['key']] = [
                    'label' => $stage['label'],
                    'order' => $order++,
                    'phase' => $phase['key'],
                    'requires' => $stage['requires'],
                ];
            }
        }

        return $stages;
    }

    /**
     * Phase metadata containing the given stage key, or null when the stage
     * is not part of the configured lifecycle.
     *
     * @return array{key: string, label: string, gate: bool}|null
     */
    public static function phaseForStage(string $stageKey): ?array
    {
        foreach (static::configuredPhases() as $phase) {
            foreach ($phase['stages'] as $stage) {
                if ($stage['key'] === $stageKey) {
                    return ['key' => $phase['key'], 'label' => $phase['label'], 'gate' => $phase['gate']];
                }
            }
        }

        return null;
    }

    /**
     * Keys of stages that sit after the first incomplete stage in the
     * configured lifecycle — i.e. stages that may not be started yet.
     * The first incomplete stage itself is startable and is not included.
     *
     * @return array<int, string>
     */
    public static function lockedStageKeys(Site $site): array
    {
        $statuses = $site->activeStages()->pluck('status', 'stage');
        $locked = false;
        $keys = [];

        foreach (array_keys(static::configuredStages()) as $key) {
            if ($locked) {
                $keys[] = $key;

                continue;
            }

            if (($statuses[$key] ?? 'not_started') !== 'completed') {
                $locked = true;
            }
        }

        return $keys;
    }

    /**
     * Required info fields for a stage's forward transitions.
     *
     * @return array<int, string>
     */
    public static function requirementsForStage(string $stageKey): array
    {
        $meta = static::configuredStages()[$stageKey] ?? null;

        return $meta['requires'] ?? [];
    }

    /**
     * Normalize raw phase config into the canonical structure.
     *
     * @param  array<int, mixed>  $phases
     * @return array<int, array{key: string, label: string, gate: bool, stages: array<int, array{key: string, label: string, requires: array<int, string>}>}>
     */
    private static function normalizePhases(array $phases): array
    {
        $normalized = [];
        $phaseOrder = 1;

        foreach ($phases as $phase) {
            if (! is_array($phase)) {
                continue;
            }

            $label = trim((string) ($phase['label'] ?? ''));
            $key = trim((string) ($phase['key'] ?? '')) ?: Str::slug($label, '_');

            if ($label === '' || $key === '') {
                continue;
            }

            $stages = [];
            foreach (($phase['stages'] ?? []) as $stage) {
                if (! is_array($stage)) {
                    continue;
                }

                $stageLabel = trim((string) ($stage['label'] ?? ''));
                $stageKey = trim((string) ($stage['key'] ?? '')) ?: Str::slug($stageLabel, '_');

                if ($stageLabel === '' || $stageKey === '') {
                    continue;
                }

                $requires = collect($stage['requires'] ?? [])
                    ->map(fn ($r): string => (string) $r)
                    ->filter(fn (string $r): bool => in_array($r, ['remarks'], true))
                    ->unique()->values()->all();

                $stages[] = ['key' => $stageKey, 'label' => $stageLabel, 'requires' => $requires];
            }

            if ($stages === []) {
                continue;
            }

            $normalized[] = [
                'key' => $key,
                'label' => $label,
                'gate' => filter_var($phase['gate'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'order' => $phaseOrder++,
                'stages' => $stages,
            ];
        }

        return $normalized !== [] ? $normalized : static::PHASES;
    }

    protected $fillable = [
        'site_id',
        'phase_key',
        'stage',
        'label',
        'stage_order',
        'status',
        'progress',
        'completed_at',
        'planned_duration_days',
        'started_at',
        'planned_end_date',
        'delay_reason',
        'delay_acknowledged_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'completed_at' => 'date:Y-m-d',
            'planned_duration_days' => 'integer',
            'started_at' => 'date:Y-m-d',
            'planned_end_date' => 'date:Y-m-d',
            'delay_acknowledged_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    protected function dateLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->completed_at !== null) {
                return Carbon::parse($this->completed_at)->format('M d');
            }

            return match ($this->status) {
                'approved' => 'Approved',
                'under_review' => 'Awaiting Approval',
                'in_progress' => 'Ongoing',
                'on_hold' => 'On Hold',
                'completed' => 'Done',
                default => 'Not Started',
            };
        });
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(StageHistory::class);
    }

    protected function elapsedDays(): Attribute
    {
        return Attribute::get(function (): int {
            if ($this->started_at === null) {
                return 0;
            }

            return (int) Carbon::parse($this->started_at)->diffInDays(now());
        });
    }

    protected function isOverdue(): Attribute
    {
        return Attribute::get(function (): bool {
            if ($this->planned_duration_days === null || $this->started_at === null) {
                return false;
            }

            if ($this->status === 'completed' || $this->delay_acknowledged_at !== null) {
                return false;
            }

            return $this->elapsed_days > $this->planned_duration_days;
        });
    }

    protected function delayDays(): Attribute
    {
        return Attribute::get(function (): int {
            if (! $this->is_overdue) {
                return 0;
            }

            return $this->elapsed_days - $this->planned_duration_days;
        });
    }
}
