<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\StageHistory;
use App\Support\StageDelayAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StageController extends Controller
{
    /**
     * Render construction stages matrix and history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $sites = Site::with('project', 'stages')
            ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('sites.id', $user->visibleSites()->modelKeys() ?: [0]))
            ->orderBy('name')->get();
        $sites->each->ensureStages();
        $sites->load('stages');

        // Sort: sites with delays first, then active work, then the rest
        $sites = $sites->sortByDesc(function (Site $site): int {
            $delayCount = $site->activeStages()->filter(fn (SiteStage $s): bool => $s->is_overdue)->count();
            $activeCount = $site->activeStages()->filter(fn (SiteStage $s): bool => in_array($s->status, ['in_progress', 'under_review', 'approved'], true))->count();

            return ($delayCount * 100) + ($activeCount * 10);
        })->values();

        $siteStageCards = $sites->map(static function (Site $site) use ($user): array {
            $lockedKeys = SiteStage::lockedStageKeys($site);

            return [
                'site_id' => $site->id,
                'site_code' => $site->code,
                'site_name' => $site->name,
                'project_name' => $site->project_name,
                'delay_count' => $site->activeStages()->filter(fn (SiteStage $s): bool => $s->is_overdue)->count(),
                'active_count' => $site->activeStages()->filter(fn (SiteStage $s): bool => in_array($s->status, ['in_progress', 'under_review', 'approved'], true))->count(),
                'awaiting_count' => $site->activeStages()->where('status', 'under_review')->count(),
                'stages' => $site->activeStages()->map(static fn (SiteStage $stage): array => [
                    'stage_id' => $stage->id,
                    'key' => $stage->stage,
                    'label' => $stage->label,
                    'status' => $stage->status,
                    'progress' => $stage->progress,
                    'date_label' => $stage->date_label,
                    'planned_duration_days' => $stage->planned_duration_days,
                    'started_at' => $stage->started_at?->toDateString(),
                    'planned_end_date' => $stage->planned_end_date?->toDateString(),
                    'completed_at' => $stage->completed_at?->toDateString(),
                    'is_overdue' => $stage->is_overdue,
                    'delay_days' => $stage->delay_days,
                    'delay_reason' => $stage->delay_reason,
                    'delay_acknowledged_at' => $stage->delay_acknowledged_at?->toDateTimeString(),
                    'can_update' => $user->canUpdateStage($stage->stage),
                    'can_approve' => $user->canApproveStage($stage->stage),
                    'sequence_locked' => in_array($stage->stage, $lockedKeys, true)
                        && in_array($stage->status, ['not_started', 'on_hold'], true),
                ])->all(),
            ];
        })->all();

        $allSiteStages = $sites->flatMap(fn (Site $site) => $site->activeStages());

        $historyQuery = StageHistory::with('site', 'user')->latest();

        if (! $user->seesAllSites()) {
            $historyQuery->whereIn('site_id', $sites->pluck('id')->all() ?: [0]);
        }

        return view('stages.index', [
            'siteStageCards' => $siteStageCards,
            'stageHistory' => $historyQuery->limit(25)->get(),
            'progressSites' => $sites->map(static function (Site $site): array {
                $lockedKeys = SiteStage::lockedStageKeys($site);

                return [
                    'id' => $site->id,
                    'code' => $site->code,
                    'name' => $site->name,
                    'stages' => $site->activeStages()->mapWithKeys(static fn (SiteStage $stage): array => [
                        $stage->stage => [
                            'status' => $stage->status,
                            'progress' => $stage->progress,
                            'label' => $stage->label,
                            'sequence_locked' => in_array($stage->stage, $lockedKeys, true)
                                && in_array($stage->status, ['not_started', 'on_hold'], true),
                        ],
                    ])->all(),
                ];
            })->values()->all(),
            'stageStats' => [
                'sites' => $sites->count(),
                'delayed' => $allSiteStages->where('is_overdue', true)->count(),
                'active' => $allSiteStages->whereIn('status', ['in_progress', 'under_review', 'approved'])->count(),
                'completed' => $allSiteStages->where('status', 'completed')->count(),
            ],
        ]);
    }

    /**
     * Store a stage progress update and record transition history.
     */
    public function update(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'stage' => ['required', 'string', 'in:'.implode(',', array_keys(SiteStage::configuredStages()))],
            'status' => ['required', 'string', 'in:not_started,in_progress,under_review,approved,completed,on_hold'],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($this->stageOldInput($request));
        }

        $validated = $validator->validated();
        $user = $request->user();

        $requiresApproval = in_array($validated['status'], ['approved', 'completed'], true);

        if ($requiresApproval && ! $user->canApproveStage($validated['stage'])) {
            return back()->with('error', 'Your role cannot approve this stage.');
        }

        if (! $requiresApproval && ! $user->canUpdateStage($validated['stage'])) {
            return back()->with('error', 'Your role cannot update this stage.');
        }

        if (! $user->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to update stages for this site.');
        }

        $site = Site::findOrFail($validated['site_id']);
        $site->ensureStages();

        // Stage sequence + phase gate apply to every role, including
        // Director/Admin — lifecycle order is absolute.
        if (in_array($validated['status'], self::FORWARD_STATUSES, true)) {
            $currentStatus = $site->stages()->where('stage', $validated['stage'])->value('status') ?? 'not_started';

            // Stage sequence: a stage may not be started while any earlier
            // configured stage is incomplete. Already-active stages keep
            // moving so in-flight work is never stranded.
            $blocker = in_array($currentStatus, ['not_started', 'on_hold'], true)
                ? $this->sequenceBlocker($site, $validated['stage'])
                : null;
            $blocker ??= $this->gateBlocker($site, $validated['stage']);

            if ($blocker !== null) {
                return back()->with('error', $blocker)->withInput($this->stageOldInput($request));
            }
        }

        // Stage requirements: remarks demanded when a stage moves into
        // review or beyond (in_progress stays lightweight).
        if (in_array($validated['status'], self::REVIEW_STATUSES, true)) {
            $missing = $this->missingRequirements($validated);

            if ($missing !== []) {
                return back()->with('error', 'This stage requires: '.implode(', ', $missing).'.')->withInput($this->stageOldInput($request));
            }
        }

        try {
            $stage = $site->stages()->where('stage', $validated['stage'])->firstOrFail();

            $isDelayAlert = false;
            $delayDays = 0;

            DB::transaction(function () use ($stage, $validated, $request, &$isDelayAlert, &$delayDays): void {
                $remarks = $validated['remarks'] ?? null;

                $updateData = [
                    'status' => $validated['status'],
                    'progress' => $validated['progress'],
                    'completed_at' => $validated['status'] === 'completed' ? now()->toDateString() : null,
                ];

                // Auto-track started_at when stage transitions to active states
                $activeStatuses = ['in_progress', 'under_review', 'approved'];
                if (in_array($validated['status'], $activeStatuses, true) && $stage->started_at === null) {
                    $updateData['started_at'] = now()->toDateString();

                    // Calculate planned_end_date if duration is set
                    if ($stage->planned_duration_days !== null) {
                        $updateData['planned_end_date'] = now()->addDays($stage->planned_duration_days)->toDateString();
                    }
                }

                // Clear delay acknowledgment if stage is completed
                if ($validated['status'] === 'completed' && $stage->delay_acknowledged_at !== null) {
                    $updateData['delay_acknowledged_at'] = now();
                }

                $stage->update($updateData);

                StageHistory::create([
                    'site_id' => $stage->site_id,
                    'site_stage_id' => $stage->id,
                    'stage_label' => $stage->label,
                    'from_status' => $stage->getOriginal('status'),
                    'to_status' => $validated['status'],
                    'from_progress' => (int) $stage->getOriginal('progress'),
                    'to_progress' => $validated['progress'],
                    'user_id' => $request->user()->id,
                    'actor' => $request->user()->name.' ('.$request->user()->role.')',
                    'remarks' => $remarks,
                ]);

                // Check for delay after update
                $stage->refresh();
                if ($stage->is_overdue && $stage->delay_acknowledged_at === null) {
                    $isDelayAlert = true;
                    $delayDays = $stage->delay_days;

                    StageHistory::create([
                        'site_id' => $stage->site_id,
                        'site_stage_id' => $stage->id,
                        'stage_label' => $stage->label,
                        'from_status' => $validated['status'],
                        'to_status' => $validated['status'],
                        'from_progress' => $validated['progress'],
                        'to_progress' => $validated['progress'],
                        'user_id' => $request->user()->id,
                        'actor' => $request->user()->name.' ('.$request->user()->role.')',
                        'remarks' => 'Stage exceeded planned duration by '.$delayDays.' days',
                        'delay_days' => $delayDays,
                        'is_delay_alert' => true,
                    ]);
                }
            });

            // Roll progress up to phases and the site, and sync phase timelines.
            $site->refresh();
            $site->recalculateProgress();
            $this->syncPhaseTimeline($site->fresh('stages'), $validated['stage']);

            $message = "{$stage->label} updated for {$site->name}.";
            if ($isDelayAlert) {
                $message .= " WARNING: Stage is {$delayDays} days overdue. Please acknowledge the delay.";
            }

            return redirect()
                ->route('stages.index')
                ->with('success', $message);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput($this->stageOldInput($request));
        }
    }

    /**
     * Remarks-only stage update: the caller supplies remarks plus an action;
     * the resulting status and progress are derived from the stage's current
     * state so the lifecycle stays consistent for every role.
     */
    public function quickUpdate(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'stage' => ['required', 'string', 'in:'.implode(',', array_keys(SiteStage::configuredStages()))],
            'action' => ['required', 'string', 'in:start,progress,submit,approve,return'],
            'remarks' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $user = $request->user();
        $site = Site::findOrFail($validated['site_id']);
        $site->ensureStages();
        $stage = $site->stages()->where('stage', $validated['stage'])->firstOrFail();

        $status = (string) $stage->status;
        $progress = (int) $stage->progress;
        $action = $validated['action'];

        $permitted = in_array($action, ['approve', 'return'], true)
            ? $user->canApproveStage($stage->stage)
            : $user->canUpdateStage($stage->stage);

        if (! $permitted) {
            return back()->with('error', in_array($action, ['approve', 'return'], true)
                ? 'Your role cannot approve this stage.'
                : 'Your role cannot update this stage.');
        }

        if ($action === 'progress' && $status === 'in_progress' && $progress >= 90) {
            return back()->with('error', "{$stage->label} is already at {$progress}% — submit it for approval instead.");
        }

        $target = match ($action) {
            'start' => in_array($status, ['not_started', 'on_hold'], true)
                ? ['status' => 'in_progress', 'progress' => max($progress, 10)]
                : null,
            'progress' => $status === 'in_progress'
                ? ['status' => 'in_progress', 'progress' => min($progress + 20, 90)]
                : null,
            'submit' => $status === 'in_progress'
                ? ['status' => 'under_review', 'progress' => 100]
                : null,
            'approve' => in_array($status, ['under_review', 'approved'], true)
                ? ['status' => 'completed', 'progress' => 100]
                : null,
            'return' => $status === 'under_review'
                ? ['status' => 'in_progress', 'progress' => $progress]
                : null,
            default => null,
        };

        if ($target === null) {
            $label = ucwords(str_replace('_', ' ', $status));

            return back()->with('error', "This action is not available while {$stage->label} is {$label}.");
        }

        $request->merge([
            'status' => $target['status'],
            'progress' => $target['progress'],
        ]);

        return $this->update($request);
    }

    /**
     * Statuses that move a stage forward and therefore trigger phase gates
     * and per-stage information requirements.
     */
    private const FORWARD_STATUSES = ['in_progress', 'under_review', 'approved', 'completed'];

    /**
     * Statuses that demand the stage's configured requirements (remarks).
     */
    private const REVIEW_STATUSES = ['under_review', 'approved', 'completed'];

    /**
     * Name the first incomplete stage blocking this stage's start, or null
     * when every earlier configured stage is completed.
     */
    private function sequenceBlocker(Site $site, string $stageKey): ?string
    {
        $statuses = $site->stages()->pluck('status', 'stage');

        foreach (SiteStage::configuredStages() as $key => $meta) {
            if ($key === $stageKey) {
                return null;
            }

            if (($statuses[$key] ?? 'not_started') !== 'completed') {
                return 'Complete "'.$meta['label'].'" before starting this stage.';
            }
        }

        return null;
    }

    /**
     * Name the first incomplete stage blocking this stage's phase gate.
     */
    private function gateBlocker(Site $site, string $stageKey): ?string
    {
        $phases = SiteStage::configuredPhases();
        $targetIndex = null;

        foreach ($phases as $i => $phase) {
            if (in_array($stageKey, array_column($phase['stages'], 'key'), true)) {
                $targetIndex = $i;
                break;
            }
        }

        if ($targetIndex === null || $targetIndex === 0) {
            return null;
        }

        $targetPhase = $phases[$targetIndex];

        if (! $targetPhase['gate']) {
            return null;
        }

        $statuses = $site->stages()->pluck('status', 'stage');

        for ($i = 0; $i < $targetIndex; $i++) {
            foreach ($phases[$i]['stages'] as $earlier) {
                if (($statuses[$earlier['key']] ?? 'not_started') !== 'completed') {
                    return '"'.$targetPhase['label'].'" is gated — complete all stages in "'.$phases[$i]['label'].'" first.';
                }
            }
        }

        return null;
    }

    /**
     * Human-readable names of requirement fields still missing from the
     * submission (only checked on forward transitions).
     *
     * @param  array<string, mixed>  $validated
     * @return array<int, string>
     */
    private function missingRequirements(array $validated): array
    {
        $requires = SiteStage::requirementsForStage((string) $validated['stage']);
        $missing = [];

        if (in_array('remarks', $requires, true) && trim((string) ($validated['remarks'] ?? '')) === '') {
            $missing[] = 'remarks';
        }

        return $missing;
    }

    /**
     * Form input preserved on validation/flow errors.
     *
     * @return array<string, mixed>
     */
    private function stageOldInput(Request $request): array
    {
        return $request->except('deliverables');
    }

    /**
     * Acknowledge a stage delay with a reason.
     */
    public function acknowledgeDelay(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'delay_reason' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $stage = SiteStage::with('site')->findOrFail($id);

        if (! $request->user()->canAccessSite((int) $stage->site_id)) {
            return back()->with('error', 'You are not authorized to acknowledge delays for this site.');
        }

        try {
            StageDelayAlert::acknowledge($stage, $validator->validated()['delay_reason'], $request->user());

            return redirect()
                ->route('stages.index')
                ->with('success', "Delay for {$stage->label} acknowledged.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Keep the phase timeline in sync after a stage update: progress is the
     * member-stage average, actual start is the earliest stage start, and
     * actual end is set once every stage in the phase is completed.
     * Approved baseline dates are never overwritten — they are set manually.
     */
    private function syncPhaseTimeline(Site $site, string $stageKey): void
    {
        $phase = collect(SiteStage::configuredPhases())
            ->first(fn (array $p): bool => in_array($stageKey, array_column($p['stages'], 'key'), true));

        if ($phase === null) {
            return;
        }

        $memberKeys = array_column($phase['stages'], 'key');
        $members = $site->activeStages()->whereIn('stage', $memberKeys);

        if ($members->isEmpty()) {
            return;
        }

        $started = $members->contains(fn (SiteStage $s): bool => $s->started_at !== null || $s->status !== 'not_started');

        $timeline = PhaseTimeline::firstOrNew([
            'site_id' => $site->id,
            'phase_name' => $phase['label'],
        ]);

        if (! $timeline->exists && ! $started) {
            return;
        }

        if ($timeline->actual_start_date === null && $started) {
            $timeline->actual_start_date = $members->min('started_at') ?? now()->toDateString();
        }

        $timeline->progress = (int) round((float) $members->avg('progress'));

        if ($members->every(fn (SiteStage $s): bool => $s->status === 'completed') && $timeline->actual_end_date === null) {
            $timeline->actual_end_date = now()->toDateString();
        }

        $timeline->save();
    }
}
