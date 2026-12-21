<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

/**
 * Site-level team membership: Project Managers and project-scoped roles
 * (e.g. Architect) are assigned to individual sites via the user_sites
 * pivot — never to whole projects. Administrator is excluded because it
 * already sees everything.
 */
class SiteTeam
{
    /**
     * Role names eligible for site team assignment.
     *
     * @return array<int, string>
     */
    public static function roleNames(): array
    {
        return Role::permission('sites.project-scoped')
            ->where('name', '!=', 'Administrator')
            ->pluck('name')
            ->push('Project Manager')
            ->reject(fn (string $name): bool => $name === 'Administrator')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Users eligible for site team assignment, ordered by name.
     *
     * @return Collection<int, User>
     */
    public static function users(): Collection
    {
        return User::whereIn('role', self::roleNames())
            ->orderBy('name')
            ->get(['id', 'name', 'role']);
    }
}
