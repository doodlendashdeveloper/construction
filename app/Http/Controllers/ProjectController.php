<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class ProjectController extends Controller
{
    /**
     * Render construction projects listing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('projects.index', [
            'projects' => Project::withCount('sites')->withAvg('sites', 'progress')
                ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('projects.id', $user->visibleProjectIds() ?: [0]))
                ->latest()->get(),
        ]);
    }

    /**
     * Render construction project creation form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canManageProjects(), 403);

        return view('projects.create');
    }

    /**
     * Render construction project edit form.
     */
    public function edit(Request $request, int $id): View
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessProject($id), 403);

        return view('projects.edit', [
            'project' => Project::findOrFail($id),
        ]);
    }

    /**
     * Update a construction project's details.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessProject($id), 403);

        $project = Project::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules($request));

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $project->update($validator->validated());

            return redirect()
                ->route('projects.show', $project->id)
                ->with('success', "Project {$project->name} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a construction project and its dependent records.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessProject($id), 403);

        $project = Project::withCount('sites')->findOrFail($id);

        try {
            $name = $project->name;
            $project->delete();

            return redirect()
                ->route('projects.index')
                ->with('success', "Project {$name} has been deleted along with its sites and records.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store a new construction project with its operational sites.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);

        $validator = Validator::make($request->all(), [
            ...$this->rules($request),
            'sites' => ['nullable', 'array'],
            'sites.*.name' => ['nullable', 'string', 'max:190'],
            'sites.*.location' => ['nullable', 'string', 'max:255'],
            'sites.*.supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'sites.*.start_date' => ['nullable', 'date'],
            'sites.*.description' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $project = DB::transaction(function () use ($validated, $request): Project {
                $project = Project::create([
                    ...collect($validated)->except('sites')->all(),
                    'code' => 'TMP-'.Str::random(8),
                    'user_id' => $request->user()->id,
                ]);

                $project->assignGeneratedCode();

                $sites = $validated['sites'] ?? [];
                $siteBudget = count($sites) > 0
                    ? round(((float) ($validated['budget'] ?? 0)) / count($sites), 2)
                    : 0;

                foreach ($sites as $siteData) {
                    $this->createSite($project, $siteData, $siteBudget);
                }

                return $project;
            });

            return redirect()
                ->route('projects.index')
                ->with('success', 'Project '.($project->name ?: $project->code)." ({$project->code}) created with ".count($validated['sites'] ?? []).' site(s).');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single construction project overview and its sites.
     */
    public function show(Request $request, int $id): View
    {
        abort_unless($request->user()->canAccessProject($id), 403);

        $project = Project::with(['sites.manager', 'sites.stages', 'assignees'])->findOrFail($id);

        $projectSites = $project->sites;
        if (! $request->user()->seesAllSites() && ! $request->user()->isProjectManager()) {
            $allowed = $request->user()->visibleSites()->modelKeys();
            $projectSites = $projectSites->whereIn('id', $allowed)->values();
        }

        return view('projects.show', [
            'project' => $project,
            'projectSites' => $projectSites,
            'supervisors' => User::whereIn('role', ['Site Manager', 'Administrator'])->orderBy('name')->get(['id', 'name', 'role']),
            'siteManagers' => User::whereIn('role', ['Site Manager', 'Administrator'])->orderBy('name')->get(['id', 'name', 'role']),
            'projectTeam' => $project->assignees->whereIn('role', $this->teamRoleNames())->values(),
            'teamUsers' => User::whereIn('role', $this->teamRoleNames())->orderBy('name')->get(['id', 'name', 'role']),
            'canAssignTeam' => $request->user()->canAssignTeam() && $request->user()->canAccessProject($id),
        ]);
    }

    /**
     * Sync the project's assignable team (Architects and Project Managers).
     * Membership in other roles is left untouched.
     */
    public function syncTeam(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canAssignTeam(), 403);
        abort_unless($request->user()->canAccessProject($id), 403);

        $project = Project::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $teamRoles = $this->teamRoleNames();
        $allowedIds = User::whereIn('id', $validator->validated()['user_ids'] ?? [])
            ->whereIn('role', $teamRoles)
            ->pluck('id');

        try {
            DB::transaction(function () use ($project, $allowedIds, $teamRoles): void {
                $currentTeamIds = $project->assignees()
                    ->whereIn('users.role', $teamRoles)
                    ->pluck('users.id');

                $project->assignees()->detach($currentTeamIds->diff($allowedIds)->all());
                $project->assignees()->syncWithoutDetaching($allowedIds->all());
            });

            return redirect()
                ->route('projects.show', $project->id)
                ->with('success', "Project team for {$project->name} updated.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Assign (or clear) the Site Manager responsible for one of the
     * project's sites. PMs use this for sites inside their assigned
     * projects; the assignee grant gives the SM operational access.
     */
    public function assignSiteManager(Request $request, int $id, int $siteId): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessProject($id), 403);

        $project = Project::findOrFail($id);
        $site = $project->sites()->findOrFail($siteId);

        $validator = Validator::make($request->all(), [
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['Site Manager', 'Administrator'])],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $managerId = $validator->validated()['manager_id'] ?? null;

            $site->update(['manager_id' => $managerId]);

            // Keep the user_sites grant in sync so the SM can actually
            // reach the site's operational modules.
            if ($managerId !== null) {
                $site->assignees()->syncWithoutDetaching([$managerId]);
            }

            return redirect()
                ->route('projects.show', $project->id)
                ->with('success', "Site manager for {$site->name} updated.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Store an additional site under an existing project.
     */
    public function storeSite(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        abort_unless($request->user()->canAccessProject($id), 403);

        $project = Project::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:190'],
            'location' => ['nullable', 'string', 'max:255'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $site = $this->createSite($project, $validator->validated(), (float) $project->budget);

            return redirect()
                ->route('projects.show', $project->id)
                ->with('success', "Site {$site->name} ({$site->code}) added to {$project->name}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * @param  array<string, mixed>  $siteData
     */
    private function createSite(Project $project, array $siteData, float $budget): Site
    {
        $site = Site::create([
            'project_id' => $project->id,
            'code' => 'TMP-'.Str::random(8),
            'name' => $siteData['name'] ?? null,
            'location' => $siteData['location'] ?? null,
            'supervisor_id' => $siteData['supervisor_id'] ?? null,
            'start_date' => $siteData['start_date'] ?? null,
            'description' => $siteData['description'] ?? null,
            'city' => $project->city,
            'budget' => $budget,
            'progress' => 0,
            'status' => 'active',
        ]);

        $site->assignGeneratedCode();
        $site->ensureStages();

        return $site;
    }

    /**
     * Role names eligible for project team membership: Project Manager plus
     * any role granted the sites.project-scoped permission (e.g. Architect
     * or custom design/oversight roles).
     *
     * @return array<int, string>
     */
    private function teamRoleNames(): array
    {
        return Role::permission('sites.project-scoped')->pluck('name')
            ->push('Project Manager')
            ->unique()->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request): array
    {
        return [
            'name' => ['nullable', 'string', 'max:190'],
            'client' => ['nullable', 'string', 'max:190'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'url', 'max:500'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
            'department' => ['nullable', 'string', Rule::in(Setting::list('projects.departments'))],
            'status' => ['nullable', 'string', Rule::in(Setting::list('projects.statuses'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'budget' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
