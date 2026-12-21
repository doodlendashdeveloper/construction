<?php

namespace App\Models;

use App\Models\Concerns\GeneratesCode;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Site extends Model
{
    use GeneratesCode, HasFactory;

    protected $fillable = [
        'project_id',
        'code',
        'name',
        'location',
        'city',
        'manager_id',
        'supervisor_id',
        'start_date',
        'budget',
        'progress',
        'status',
        'priority',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'budget' => 'decimal:2',
            'progress' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(SiteStage::class)->orderBy('stage_order');
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(StageHistory::class)->latest();
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(PhaseTimeline::class);
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class)->latest('report_date')->latest('id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(SiteRequest::class)->latest();
    }

    public function media(): HasMany
    {
        return $this->hasMany(MediaAttachment::class);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_sites');
    }

    /**
     * Ensure every configured lifecycle stage exists for this site and that
     * phase_key stays in sync with the current phase configuration.
     *
     * @param  array<string, int>|null  $durations  Optional map of stage key => planned_duration_days
     */
    public function ensureStages(?array $durations = null): void
    {
        $existing = $this->stages()->pluck('stage')->all();

        foreach (SiteStage::configuredStages() as $key => $meta) {
            if (! in_array($key, $existing, true)) {
                $this->stages()->create([
                    'stage' => $key,
                    'phase_key' => $meta['phase'],
                    'label' => $meta['label'],
                    'stage_order' => $meta['order'],
                    'status' => 'not_started',
                    'progress' => 0,
                    'planned_duration_days' => $durations[$key] ?? null,
                ]);
            } else {
                $this->stages()
                    ->where('stage', $key)
                    ->where(fn ($q) => $q->whereNull('phase_key')->orWhere('phase_key', '!=', $meta['phase'])->orWhere('stage_order', '!=', $meta['order']))
                    ->update(['phase_key' => $meta['phase'], 'stage_order' => $meta['order']]);
            }
        }

        $this->unsetRelation('stages');
        $this->load('stages');
    }

    /**
     * Stage rows that belong to the currently configured lifecycle —
     * excludes orphaned rows from removed/reconfigured stages.
     *
     * @return Collection<int, SiteStage>
     */
    public function activeStages(): Collection
    {
        $stages = $this->relationLoaded('stages') ? $this->stages : $this->stages()->get();
        $keys = array_keys(SiteStage::configuredStages());

        return $stages->whereIn('stage', $keys)->values();
    }

    /**
     * Recalculate site progress as the equal-weight average of phase
     * progresses (each phase = average of its member stages).
     */
    public function recalculateProgress(): void
    {
        $stages = $this->activeStages();
        $phaseProgress = [];

        foreach (SiteStage::configuredPhases() as $phase) {
            $memberKeys = array_column($phase['stages'], 'key');
            $member = $stages->whereIn('stage', $memberKeys);

            if ($member->isNotEmpty()) {
                $phaseProgress[] = (float) $member->avg('progress');
            }
        }

        $progress = $phaseProgress === [] ? 0 : (int) round(array_sum($phaseProgress) / count($phaseProgress));

        if ((int) $this->progress !== $progress) {
            $this->forceFill(['progress' => $progress])->save();
        }
    }

    /**
     * Average progress of the stages inside a phase (0-100), or null when
     * the phase has no stage rows on this site.
     */
    public function phaseProgress(string $phaseKey): ?float
    {
        $phase = collect(SiteStage::configuredPhases())->firstWhere('key', $phaseKey);

        if ($phase === null) {
            return null;
        }

        $member = $this->activeStages()->whereIn('stage', array_column($phase['stages'], 'key'));

        return $member->isEmpty() ? null : (float) $member->avg('progress');
    }

    /**
     * Sync planned duration days for existing stages.
     *
     * @param  array<string, int|null>  $durations  Map of stage key => planned_duration_days (null to clear)
     */
    public function syncStageDurations(array $durations): void
    {
        foreach ($durations as $stageKey => $days) {
            $this->stages()
                ->where('stage', $stageKey)
                ->update(['planned_duration_days' => $days]);
        }

        $this->unsetRelation('stages');
        $this->load('stages');
    }

    public function generateCode(): string
    {
        $city = $this->city ?: $this->project?->city;
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $city), 0, 3)) ?: 'SITE';

        return 'SITE-'.$prefix.'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    protected function projectName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->project?->name);
    }

    protected function erpProjectCode(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->project?->code);
    }

    protected function managerName(): Attribute
    {
        return Attribute::get(fn (): string => $this->manager?->name ?? 'Unassigned');
    }

    protected function supervisorName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->supervisor?->name);
    }

    protected function assignedUsersCount(): Attribute
    {
        return Attribute::get(function (): int {
            if ($this->relationLoaded('assignees')) {
                return $this->assignees->count();
            }

            return $this->assignees()->count();
        });
    }

    protected function budgetFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->budget));
    }

    protected function priorityBadgeClass(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->priority) {
            'urgent' => 'od-badge-danger',
            'high' => 'od-badge-warning',
            'low' => 'od-badge-info',
            default => 'od-badge-neutral',
        });
    }

    protected function currentStageLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $stages = $this->activeStages();

            if ($stages->isEmpty()) {
                return 'Not Started';
            }

            $current = $stages->first(fn (SiteStage $stage): bool => $stage->status !== 'completed');

            return $current?->label ?? 'Completed';
        });
    }

    protected function currentPhaseLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            $stages = $this->activeStages();

            if ($stages->isEmpty()) {
                return null;
            }

            $current = $stages->first(fn (SiteStage $stage): bool => $stage->status !== 'completed') ?? $stages->last();

            return $current ? SiteStage::phaseForStage($current->stage)['label'] ?? null : null;
        });
    }
}
