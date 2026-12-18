<?php

namespace App\Support;

/**
 * Built-in role names seeded by RolesAndPermissionsSeeder. These roles are
 * protected from rename/delete in the roles admin UI because users.role
 * stores the role name as a string and several capability checks match on it.
 */
final class SystemRoles
{
    /**
     * @var array<int, string>
     */
    public const NAMES = [
        'Administrator',
        'Project Director',
        'HOD',
        'Project Manager',
        'Architect',
        'Site Manager',
    ];

    public static function isSystem(string $name): bool
    {
        return in_array($name, self::NAMES, true);
    }
}
