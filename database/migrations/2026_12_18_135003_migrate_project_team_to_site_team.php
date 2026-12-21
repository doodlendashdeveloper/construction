<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Team membership moved from project level (user_projects) to site level
     * (user_sites). Copy each team member's project assignment onto every
     * site of that project so their effective access is preserved.
     * Administrator is excluded — it already sees everything.
     */
    public function up(): void
    {
        $teamRoles = DB::table('roles')
            ->join('role_has_permissions', 'roles.id', '=', 'role_has_permissions.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('permissions.name', 'sites.project-scoped')
            ->where('roles.name', '!=', 'Administrator')
            ->pluck('roles.name')
            ->push('Project Manager')
            ->unique()
            ->all();

        $assignments = DB::table('user_projects')
            ->join('users', 'users.id', '=', 'user_projects.user_id')
            ->join('sites', 'sites.project_id', '=', 'user_projects.project_id')
            ->whereIn('users.role', $teamRoles)
            ->select('user_projects.user_id', 'sites.id as site_id')
            ->get();

        $now = now();
        foreach ($assignments as $row) {
            DB::table('user_sites')->insertOrIgnore([
                'user_id' => $row->user_id,
                'site_id' => $row->site_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Site-level rows created by this migration are indistinguishable
        // from manually assigned ones, so rollback is intentionally a no-op.
    }
};
