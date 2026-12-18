<?php

namespace App\Support;

/**
 * Single source of truth mapping route-name prefixes to the permission
 * required to enter a module. The permission name is the prefix itself
 * (e.g. 'sites.', 'demands.ledger'); permissions are managed in the
 * roles & permissions admin UI (spatie/laravel-permission).
 *
 * Modules not listed are open to every authenticated user.
 */
class ModuleAccess
{
    /**
     * Route-name prefixes that require a matching permission.
     *
     * @var array<int, string>
     */
    private const MODULE_PREFIXES = [
        'users.',
        'settings.',
        'roles.',
        'permissions.',
        'approvals.',
        'reports.',
        'reports.progress',
        'export.',
        'demands.ledger',
        'utilizations.ledger',
        'projects.',
        'sites.',
        'daily-logs.',
        'requests.',
        'media.',
        'documents.',
        'stages.',
        'timelines.',
        'demands.',
        'utilizations.',
    ];

    /**
     * All module prefixes — doubles as the module-permission catalogue.
     *
     * @return array<int, string>
     */
    public static function prefixes(): array
    {
        return self::MODULE_PREFIXES;
    }

    /**
     * The permission guarding a route name or module key, using the longest
     * matching prefix. Returns null when the module is open to all users.
     */
    public static function permissionFor(string $module): ?string
    {
        $match = null;
        $matchLength = -1;

        foreach (self::MODULE_PREFIXES as $prefix) {
            if (str_starts_with($module, $prefix) && strlen($prefix) > $matchLength) {
                $match = $prefix;
                $matchLength = strlen($prefix);
            }
        }

        return $match;
    }

    /**
     * Whether the user may enter the module identified by a route name/prefix.
     */
    public static function userCanAccess(object $user, string $module): bool
    {
        $permission = self::permissionFor($module);

        return $permission === null || $user->canAccessPermission($permission);
    }
}
