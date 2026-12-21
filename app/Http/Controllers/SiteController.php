<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Setting;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\StageHistory;
use App\Models\User;
use App\Support\SiteTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    /**
     * Render construction sites listing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('sites.index', [
            'sites' => Site::with('project', 'manager', 'supervisor', 'stages')
                ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('sites.id', $user->visibleSites()->modelKeys() ?: [0]))
                ->latest()->get(),
            'projects' => $user->seesAllSites()
                ? Project::orderBy('name')->get()
                : $user->visibleProjects(),
        ]);
    }

    /**
     * Render single site monitoring hub.
     */
    public function show(Request $request, int $id): View
    {
        abort_unless($request->user()->canAccessSite($id), 403);

        $site = Site::with([
            'project',
            'manager',
            'supervisor',
            'stages',
            'assignees',
            'timelines',
            'dailyLogs.user',
            'dailyLogs.attachments',
            'requests.requester',
            'requests.reviewer',
        ])->findOrFail($id);

        $site->ensureStages();
        $site->load('stages');

        $history = $site->stageHistories()
            ->with('user')
            ->latest()
            ->limit(10)
            ->get()
            ->map(static fn (StageHistory $entry): array => [
                'action' => 'Stage Progress Updated',
                'description' => "{$entry->stage_label}: {$entry->from_progress}% → {$entry->to_progress}% ({$entry->from_status} → {$entry->to_status})",
                'timestamp' => Carbon::parse($entry->created_at)->format('M d, H:i'),
                'actor' => $entry->actor ?? $entry->user?->name ?? 'System',
            ]);

        $lockedStageKeys = $request->user()->canOverrideGates() ? [] : SiteStage::lockedStageKeys($site);

        return view('sites.show', [
            'site' => $site,
            'canManage' => $request->user()->canManageProjects(),
            'siteStages' => $site->activeStages()->map(static function (SiteStage $stage) use ($request, $lockedStageKeys): array {
                return [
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
                    'can_update' => $request->user()->canUpdateStage($stage->stage),
                    'can_approve' => $request->user()->canApproveStage($stage->stage),
                    'sequence_locked' => in_array($stage->stage, $lockedStageKeys, true)
                        && in_array($stage->status, ['not_started', 'on_hold'], true),
                ];
            })->all(),
            'siteLogs' => $site->dailyLogs->take(5),
            'siteTimelines' => $site->timelines,
            'siteRequests' => $site->requests->take(5),
            'siteHistory' => $history,
            'siteTeam' => $site->assignees->whereIn('role', SiteTeam::roleNames())->values(),
            'teamUsers' => SiteTeam::users(),
            'canAssignTeam' => $request->user()->canAssignTeam(),
            'canAssignManager' => $request->user()->canManageProjects(),
            'siteManagers' => User::where('role', 'Site Manager')->orderBy('name')->get(['id', 'name', 'role']),
            'additionalSiteManagers' => $site->assignees
                ->where('role', 'Site Manager')
                ->where('id', '!=', $site->manager_id)
                ->values(),
        ]);
    }

    /**
     * Render site edit form.
     */
    public function edit(Request $request, int $id): View
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessSite($id), 403);

        $site = Site::with('project', 'stages')->findOrFail($id);
        $site->ensureStages();
        $site->load('stages');

        $actor = $request->user();
        $assignableRoles = $actor->canAssignTeam()
            ? ['Project Manager', 'Architect', 'Site Manager']
            : ['Site Manager'];

        return view('sites.edit', [
            'site' => $site,
            'users' => User::orderBy('name')->get(['id', 'name', 'role']),
            'assignableUsers' => User::whereIn('role', $assignableRoles)->orderBy('name')->get(['id', 'name', 'role']),
            'assigneeIds' => $site->assignees()->pluck('users.id')->all(),
            'stageDurations' => $site->activeStages()->pluck('planned_duration_days', 'stage')->all(),
        ]);
    }

    /**
     * Update site details and assignments.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessSite($id), 403);

        $site = Site::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:190'],
            'location' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'Site Manager')],
            'supervisor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'Site Manager')],
            'start_date' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(Setting::list('sites.statuses'))],
            'priority' => ['nullable', 'string', Rule::in(Setting::list('sites.priorities'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'stage_durations' => ['nullable', 'array'],
            'stage_durations.*' => ['nullable', 'integer', 'min:1', 'max:365'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            DB::transaction(function () use ($request, $site, $validator): void {
                $site->update($validator->validated());

                // Sync stage durations if provided
                if ($request->has('stage_durations')) {
                    $durations = collect($request->input('stage_durations', []))
                        ->map(fn ($days) => $days !== null && $days !== '' ? (int) $days : null)
                        ->all();
                    $site->syncStageDurations($durations);
                }

                // Sync site assignees, restricted by the actor's role:
                // PMs may only assign Site Managers; Director/Admin may also
                // assign Architects and Project Managers.
                if ($request->has('assignee_ids')) {
                    $allowedRoles = $request->user()->canAssignTeam()
                        ? ['Project Manager', 'Architect', 'Site Manager']
                        : ['Site Manager'];

                    $assigneeIds = User::whereIn('id', $request->input('assignee_ids', []))
                        ->whereIn('role', $allowedRoles)
                        ->pluck('id')
                        ->all();

                    $site->assignees()->sync($assigneeIds);
                }
            });

            return redirect()
                ->route('sites.show', $site->id)
                ->with('success', "Site {$site->name} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Assign (or clear) the site's primary Site Manager from the site page.
     * Keeps the user_sites grant in sync so the SM can reach the site.
     */
    public function assignManager(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessSite($id), 403);

        $site = Site::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'Site Manager')],
            'additional_manager_ids' => ['nullable', 'array'],
            'additional_manager_ids.*' => ['integer', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $validated = $validator->validated();

            DB::transaction(function () use ($site, $validated): void {
                $managerId = $validated['manager_id'] ?? null;

                $site->update(['manager_id' => $managerId]);

                // Site Managers with access = primary manager + additional
                // assignees, all held on the user_sites pivot.
                $smAccessIds = User::whereIn('id', $validated['additional_manager_ids'] ?? [])
                    ->where('role', 'Site Manager')
                    ->pluck('id');

                if ($managerId !== null) {
                    $smAccessIds->push($managerId);
                }
                $smAccessIds = $smAccessIds->unique()->values();

                $currentSmIds = $site->assignees()->where('role', 'Site Manager')->pluck('users.id');

                $site->assignees()->detach($currentSmIds->diff($smAccessIds)->all());
                $site->assignees()->syncWithoutDetaching($smAccessIds->all());
            });

            return redirect()
                ->route('sites.show', $site->id)
                ->with('success', "Site manager for {$site->name} updated.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Sync the site's team (PMs and project-scoped roles such as Architect)
     * via the user_sites pivot. Site Manager assignment stays on the site
     * record (manager_id) and other assignee rows are left untouched.
     */
    public function syncTeam(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canAssignTeam(), 403);
        abort_unless($request->user()->canAccessSite($id), 403);

        $site = Site::findOrFail($id);
        $teamRoles = SiteTeam::roleNames();

        $validator = Validator::make($request->all(), [
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $selectedIds = User::whereIn('id', $validator->validated()['user_ids'] ?? [])
                ->whereIn('role', $teamRoles)
                ->pluck('id');

            DB::transaction(function () use ($site, $teamRoles, $selectedIds): void {
                $currentTeamIds = $site->assignees()
                    ->whereIn('users.role', $teamRoles)
                    ->pluck('users.id');

                $site->assignees()->detach($currentTeamIds->diff($selectedIds)->all());
                $site->assignees()->syncWithoutDetaching($selectedIds->all());
            });

            return redirect()
                ->route('sites.show', $site->id)
                ->with('success', "Site team for {$site->name} updated.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
