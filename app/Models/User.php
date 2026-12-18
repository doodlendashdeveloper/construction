<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\ModuleAccess;
use App\Support\SystemRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Models\Role;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = SystemRoles::NAMES;

    protected ?Role $accessRoleCache = null;

    protected bool $accessRoleResolved = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'erp_user_id',
        'phone',
        'title',
        'department',
        'gender',
        'city',
        'postal_code',
        'address',
        'about',
        'avatar',
        'role',
        'status',
        'edit_permission',
        'delete_permission',
        'is_protected',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'avatar',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'edit_permission' => 'boolean',
            'delete_permission' => 'boolean',
            'is_protected' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Whether the user's role grants the given permission. The Administrator
     * role bypasses all checks (super-admin), mirroring the previous
     * hardcoded "admin = everything" behaviour.
     */
    public function canAccessPermission(string $permission): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        $role = $this->accessRole();

        return $role !== null && $role->hasPermissionTo($permission);
    }

    /**
     * The spatie role matching users.role, resolved once per instance.
     */
    protected function accessRole(): ?Role
    {
        if (! $this->accessRoleResolved) {
            $this->accessRoleResolved = true;
            $this->accessRoleCache = $this->role
                ? Role::where('name', $this->role)->where('guard_name', 'web')->first()
                : null;
        }

        return $this->accessRoleCache;
    }

    public function isAdministrator(): bool
    {
        return $this->hasRole('Administrator');
    }

    public function isHod(): bool
    {
        return $this->hasRole('HOD');
    }

    public function isProjectDirector(): bool
    {
        return $this->hasRole('Project Director');
    }

    public function isArchitect(): bool
    {
        return $this->hasRole('Architect');
    }

    public function isProjectManager(): bool
    {
        return $this->hasRole('Project Manager');
    }

    public function isSiteManager(): bool
    {
        return $this->hasRole('Site Manager');
    }

    /**
     * Projects, sites, stage plans and phase baselines: PM primary, Admin override.
     */
    public function canManageProjects(): bool
    {
        return $this->canAccessPermission('projects.manage');
    }

    /**
     * Operational approvals (requests, demands, utilizations): PM primary,
     * Admin override. The Project Director oversees but does not approve
     * operational spend records.
     */
    public function canApproveOperationally(): bool
    {
        return $this->canAccessPermission('operational.approve');
    }

    /**
     * Daily log verification: PM primary, Admin override.
     */
    public function canVerifyDailyLogs(): bool
    {
        return $this->canAccessPermission('daily-logs.verify');
    }

    /**
     * Daily log submission: Administrator and Site Manager (field staff).
     */
    public function canSubmitDailyLogs(): bool
    {
        return $this->canAccessPermission('daily-logs.submit');
    }

    /**
     * Media/document uploads (site photos, videos, design files, BOQ):
     * field staff, architects and the project director.
     */
    public function canUploadMedia(): bool
    {
        return $this->canAccessPermission('media.upload');
    }

    /**
     * Assigning team members to projects/sites: Director and Admin.
     * PM may assign Site Managers to sites via the site edit form.
     */
    public function canAssignTeam(): bool
    {
        return $this->canAccessPermission('team.assign');
    }

    /**
     * Resolve the permission bucket for a stage: its configured phase key,
     * or 'custom' for stages outside the lifecycle config.
     */
    protected function stagePermissionBucket(string $stage): string
    {
        return SiteStage::phaseForStage($stage)['key'] ?? 'custom';
    }

    /**
     * Whether the user may move a stage to a non-approval status
     * (in_progress, under_review, on_hold) or update its progress.
     */
    public function canUpdateStage(string $stage): bool
    {
        return $this->canAccessPermission('stage.'.$this->stagePermissionBucket($stage).'.update');
    }

    /**
     * Whether the user may update at least one configured stage — used to
     * decide if stage-update entry points (buttons/modals) should render.
     */
    public function canUpdateAnyStage(): bool
    {
        return collect(SiteStage::configuredStages())
            ->keys()
            ->contains(fn (string $stage): bool => $this->canUpdateStage($stage));
    }

    /**
     * Whether the user may update or approve at least one configured stage —
     * approve-only roles (e.g. HOD on BOQ) still get stage entry points.
     */
    public function canActOnAnyStage(): bool
    {
        return collect(SiteStage::configuredStages())
            ->keys()
            ->contains(fn (string $stage): bool => $this->canUpdateStage($stage) || $this->canApproveStage($stage));
    }

    /**
     * Whether the user may approve/complete a stage (approved/completed).
     * Designs: Director approves Architect submissions. BOQ: HOD approves
     * Director uploads. Construction: PM/Director approve.
     */
    public function canApproveStage(string $stage): bool
    {
        return $this->canAccessPermission('stage.'.$this->stagePermissionBucket($stage).'.approve');
    }

    /**
     * Whether the user may bypass phase gates (start a phase before all
     * earlier phases are complete). Granted to Director + Admin.
     */
    public function canOverrideGates(): bool
    {
        return $this->canAccessPermission('stages.gate-override');
    }

    /**
     * Whether the user may enter a module (route-name prefix or concrete
     * route name), mirroring EnsureModuleAccess for navigation rendering.
     */
    public function canAccessModule(string $module): bool
    {
        return ModuleAccess::userCanAccess($this, $module);
    }

    /**
     * Phase actuals and forecasts: Administrator only.
     */
    public function canUpdatePhaseActuals(): bool
    {
        return $this->canAccessPermission('phases.actuals');
    }

    /**
     * Approved schedule baselines may only be changed by PM/Admin.
     */
    public function canEditPhaseBaseline(): bool
    {
        return $this->canManageProjects();
    }

    /**
     * Operational submissions (requests, demands, utilizations):
     * Administrator and Site Manager. PM approves; Director oversees.
     */
    public function canSubmitOperational(): bool
    {
        return $this->canAccessPermission('operational.submit');
    }

    /**
     * Stage approval transitions — superseded by per-stage canApproveStage().
     * Retained for any generic checks.
     */
    public function canApproveStages(): bool
    {
        foreach (['design', 'boq', 'construction', 'signage', 'handover', 'custom'] as $phase) {
            if ($this->canAccessPermission("stage.{$phase}.approve")) {
                return true;
            }
        }

        return false;
    }

    public function isManagement(): bool
    {
        return $this->canAccessPermission('management.access');
    }

    /**
     * Roles that may view every site and project org-wide (Director/HOD oversight).
     */
    public function seesAllSites(): bool
    {
        return $this->canAccessPermission('sites.view-all');
    }

    /**
     * IDs of projects this user may access. Admin/HOD see all; PM sees
     * assigned projects plus projects they created; SM sees the parent
     * projects of their assigned sites (read-only context).
     *
     * @return array<int, int>
     */
    public function visibleProjectIds(): array
    {
        if ($this->seesAllSites()) {
            return Project::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        if ($this->isProjectManager()) {
            return $this->projects()->pluck('projects.id')
                ->merge(Project::where('user_id', $this->id)->pluck('id'))
                ->map(fn ($id): int => (int) $id)
                ->unique()->values()->all();
        }

        $siteProjectIds = Site::whereIn('id', $this->authorizedSites()->pluck('sites.id')
            ->merge($this->managedSites()->pluck('sites.id'))->unique())
            ->pluck('project_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()->values()->all();

        // Project-scoped roles (e.g. Architect) see every project they are a
        // team member of, plus the parent projects of directly assigned sites.
        if ($this->canAccessPermission('sites.project-scoped')) {
            return $this->projects()->pluck('projects.id')
                ->merge($siteProjectIds)
                ->map(fn ($id): int => (int) $id)
                ->unique()->values()->all();
        }

        return $siteProjectIds;
    }

    /**
     * Projects this user may access, ordered by name.
     *
     * @param  array<int, string>  $with
     * @return Collection<int, Project>
     */
    public function visibleProjects(array $with = []): Collection
    {
        $query = Project::with($with)->orderBy('name');

        if ($this->seesAllSites()) {
            return $query->get();
        }

        return $query->whereIn('projects.id', $this->visibleProjectIds() ?: [0])->get();
    }

    /**
     * Whether the user may view a project (and its read-only context).
     */
    public function canAccessProject(int $projectId): bool
    {
        if ($this->seesAllSites()) {
            return true;
        }

        return in_array($projectId, $this->visibleProjectIds(), true);
    }

    /**
     * Sites this user may access. Admin/HOD see every site; PM sees sites
     * inside their projects; SM sees authorized + directly managed sites.
     *
     * @param  array<int, string>  $with
     * @return Collection<int, Site>
     */
    public function visibleSites(array $with = ['project'])
    {
        $query = Site::with($with)->orderBy('name');

        if ($this->seesAllSites()) {
            return $query->get();
        }

        if ($this->isProjectManager()) {
            return $query->whereIn('sites.project_id', $this->visibleProjectIds() ?: [0])->get();
        }

        $directIds = $this->authorizedSites()->pluck('sites.id')
            ->merge($this->managedSites()->pluck('sites.id'))
            ->unique()->values();

        // Project-scoped roles see all sites of member projects plus any
        // sites assigned to them directly.
        if ($this->canAccessPermission('sites.project-scoped')) {
            $memberProjectIds = $this->projects()->pluck('projects.id') ?: [0];

            return $query->where(fn ($q) => $q
                ->whereIn('sites.project_id', $memberProjectIds)
                ->orWhereIn('sites.id', $directIds))->get();
        }

        return $query->whereIn('sites.id', $directIds)->get();
    }

    /**
     * Whether the user may view or submit operational records for a site.
     */
    public function canAccessSite(int $siteId): bool
    {
        if ($this->seesAllSites()) {
            return true;
        }

        if ($this->isProjectManager()) {
            return Site::whereKey($siteId)
                ->whereIn('project_id', $this->visibleProjectIds() ?: [0])
                ->exists();
        }

        $direct = $this->authorizedSites()->where('sites.id', $siteId)->exists()
            || $this->managedSites()->where('sites.id', $siteId)->exists();

        if ($direct) {
            return true;
        }

        if ($this->canAccessPermission('sites.project-scoped')) {
            return Site::whereKey($siteId)
                ->whereIn('project_id', $this->projects()->pluck('projects.id') ?: [0])
                ->exists();
        }

        return false;
    }

    /**
     * Persist the auto-generated Central ERP user identifier.
     */
    public function assignErpUserId(): void
    {
        $this->erp_user_id = 'ERP-USR-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
        $this->save();
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'user_projects');
    }

    public function authorizedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'user_sites');
    }

    public function managedSites(): HasMany
    {
        return $this->hasMany(Site::class, 'manager_id');
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    protected function projectIds(): Attribute
    {
        return Attribute::get(function (): array {
            $projects = $this->relationLoaded('projects') ? $this->projects : $this->projects()->get(['projects.id']);

            return $projects->pluck('id')->map(fn ($id): int => (int) $id)->all();
        });
    }

    protected function siteIds(): Attribute
    {
        return Attribute::get(function (): array {
            $sites = $this->relationLoaded('authorizedSites') ? $this->authorizedSites : $this->authorizedSites()->get(['sites.id']);

            return $sites->pluck('id')->map(fn ($id): int => (int) $id)->all();
        });
    }

    protected function sites(): Attribute
    {
        return Attribute::get(function (): array {
            $sites = $this->relationLoaded('authorizedSites') ? $this->authorizedSites : $this->authorizedSites()->get(['sites.code']);

            if ($sites->isEmpty()) {
                return [];
            }

            static $totalSites = null;
            $totalSites ??= Site::count();

            if ($totalSites > 0 && $sites->count() >= $totalSites) {
                return ['All Assigned Projects'];
            }

            return $sites->pluck('code')->all();
        });
    }

    protected function isCurrent(): Attribute
    {
        return Attribute::get(fn (): bool => $this->exists && auth()->id() === $this->id);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar);
    }
}
