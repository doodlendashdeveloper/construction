<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Setting;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\StageHistory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        return view('sites.show', [
            'site' => $site,
            'canManage' => $request->user()->canManageProjects(),
            'siteStages' => $site->activeStages()->map(static fn (SiteStage $stage): array => [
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
            ])->all(),
            'siteLogs' => $site->dailyLogs->take(5),
            'siteTimelines' => $site->timelines,
            'siteRequests' => $site->requests->take(5),
            'siteHistory' => $history,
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
            ? ['Architect', 'Site Manager']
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
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(Setting::list('sites.statuses'))],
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
            $site->update($validator->validated());

            // Sync stage durations if provided
            if ($request->has('stage_durations')) {
                $durations = collect($request->input('stage_durations', []))
                    ->map(fn ($days) => $days !== null && $days !== '' ? (int) $days : null)
                    ->all();
                $site->syncStageDurations($durations);
            }

            // Sync site assignees, restricted by the actor's role:
            // PMs may only assign Site Managers; Director/Admin may also assign Architects.
            if ($request->has('assignee_ids')) {
                $allowedRoles = $request->user()->canAssignTeam()
                    ? ['Architect', 'Site Manager']
                    : ['Site Manager'];

                $assigneeIds = User::whereIn('id', $request->input('assignee_ids', []))
                    ->whereIn('role', $allowedRoles)
                    ->pluck('id')
                    ->all();

                $site->assignees()->sync($assigneeIds);
            }

            return redirect()
                ->route('sites.show', $site->id)
                ->with('success', "Site {$site->name} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
