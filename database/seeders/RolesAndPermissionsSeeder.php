<?php

namespace Database\Seeders;

use App\Support\ModuleAccess;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the permission catalogue (module access + capability permissions)
 * and the built-in roles with the permission sets that reproduce the
 * application's access matrix. Administrator receives every permission;
 * User::canAccessPermission() additionally bypasses checks for it.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Capability permissions layered on top of module access.
     *
     * @var array<int, string>
     */
    private const ACTION_PERMISSIONS = [
        // Org-wide visibility & management tier
        'management.access',
        'sites.view-all',
        'sites.project-scoped',
        // Operational workflow
        'operational.submit',
        'operational.approve',
        'daily-logs.submit',
        'daily-logs.verify',
        'media.upload',
        'projects.manage',
        'team.assign',
        'phases.actuals',
        // Per-phase update/approve gates + stage-gate override
        'stage.design.update',
        'stage.design.approve',
        'stage.boq.update',
        'stage.boq.approve',
        'stage.ifc.update',
        'stage.ifc.approve',
        'stage.construction.update',
        'stage.construction.approve',
        'stage.signage.update',
        'stage.signage.approve',
        'stage.handover.update',
        'stage.handover.approve',
        'stage.custom.update',
        'stage.custom.approve',
        'stages.gate-override',
    ];

    /**
     * Role name => permissions. 'all' grants the entire catalogue.
     *
     * @var array<string, array<int, string>|string>
     */
    private const MATRIX = [
        'Administrator' => 'all',

        'Project Director' => [
            'approvals.', 'reports.', 'reports.progress', 'export.',
            'demands.ledger', 'utilizations.ledger',
            'projects.', 'sites.', 'daily-logs.', 'media.', 'documents.', 'stages.', 'timelines.',
            'management.access', 'sites.view-all', 'media.upload', 'projects.manage', 'team.assign',
            'daily-logs.verify',
            'stage.design.update', 'stage.design.approve',
            'stage.boq.update',
            'stage.ifc.update', 'stage.ifc.approve',
            'stage.construction.update', 'stage.construction.approve',
            'stage.signage.update', 'stage.signage.approve',
            'stage.handover.update', 'stage.handover.approve',
            'stage.custom.update',
            'stages.gate-override',
        ],

        'HOD' => [
            'approvals.', 'reports.', 'reports.progress', 'export.',
            'demands.ledger', 'utilizations.ledger',
            'projects.', 'sites.', 'daily-logs.', 'requests.', 'demands.', 'utilizations.',
            'media.', 'documents.', 'stages.', 'timelines.',
            'management.access', 'sites.view-all', 'daily-logs.verify',
            'stage.boq.update', 'stage.boq.approve',
            'stage.ifc.update', 'stage.ifc.approve',
        ],

        'Project Manager' => [
            'approvals.', 'reports.', 'reports.progress', 'export.',
            'demands.ledger', 'utilizations.ledger',
            'projects.', 'sites.', 'daily-logs.', 'requests.', 'demands.', 'utilizations.',
            'media.', 'documents.', 'stages.', 'timelines.',
            'management.access', 'operational.approve', 'daily-logs.verify',
            'projects.manage',
            'stage.construction.update', 'stage.construction.approve',
            'stage.signage.update', 'stage.signage.approve',
            'stage.handover.update', 'stage.handover.approve',
            'stage.custom.update', 'stage.custom.approve',
        ],

        'Architect' => [
            'projects.', 'sites.', 'daily-logs.', 'media.', 'documents.', 'stages.',
            'media.upload', 'sites.project-scoped',
            'stage.design.update', 'stage.ifc.update',
        ],

        'Site Manager' => [
            'daily-logs.', 'requests.', 'demands.', 'utilizations.',
            'operational.submit', 'daily-logs.submit', 'media.upload',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $modulePermissions = ModuleAccess::prefixes();
        $allPermissions = array_merge($modulePermissions, self::ACTION_PERMISSIONS);

        foreach ($allPermissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // DatabaseSeeder runs with model events disabled (WithoutModelEvents),
        // so spatie's saved-event cache flush never fires — reset it manually
        // or role syncing resolves against a stale empty permission cache.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::MATRIX as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions === 'all'
                ? Permission::query()->pluck('name')->all()
                : $permissions);
        }

        // Drop superseded per-stage permissions (e.g. stage.2d_design.*).
        Permission::where('name', 'like', 'stage.%')
            ->whereNotIn('name', $allPermissions)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
