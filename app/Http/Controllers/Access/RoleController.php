<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ModuleAccess;
use App\Support\SystemRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Render all roles with their permissions and assigned user counts.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->canAccessPermission('roles.'), 403);

        $roles = Role::with('permissions')->orderBy('name')->get()
            ->map(function (Role $role): Role {
                $role->setAttribute('users_count', User::where('role', $role->name)->count());

                return $role;
            });

        return view('roles.index', [
            'roles' => $roles,
            'permissions' => $this->groupedPermissions(),
            'systemRoles' => SystemRoles::NAMES,
        ]);
    }

    /**
     * Render the new-role form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canAccessPermission('roles.'), 403);

        return view('roles.form', [
            'role' => null,
            'permissions' => $this->groupedPermissions(),
        ]);
    }

    /**
     * Store a custom role with its permission set.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canAccessPermission('roles.'), 403);

        $data = $this->validateRole($request);

        if (isset($data['error'])) {
            return back()->with('error', $data['error'])->withInput();
        }

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('roles.index')
            ->with('success', "Role {$role->name} created.");
    }

    /**
     * Render the edit-role form.
     */
    public function edit(Request $request, Role $role): View
    {
        abort_unless($request->user()->canAccessPermission('roles.'), 403);

        return view('roles.form', [
            'role' => $role->load('permissions'),
            'permissions' => $this->groupedPermissions(),
        ]);
    }

    /**
     * Update a role's permissions. System roles keep their name (users.role
     * stores it as a string); custom roles may be renamed.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->canAccessPermission('roles.'), 403);

        $data = $this->validateRole($request, $role);

        if (isset($data['error'])) {
            return back()->with('error', $data['error'])->withInput();
        }

        $oldName = $role->name;

        if (! SystemRoles::isSystem($oldName)) {
            $role->update(['name' => $data['name']]);

            if ($data['name'] !== $oldName) {
                User::where('role', $oldName)->update(['role' => $data['name']]);
            }
        }

        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('roles.index')
            ->with('success', "Role {$role->name} updated.");
    }

    /**
     * Delete a custom role that has no assigned users.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->canAccessPermission('roles.'), 403);

        if (SystemRoles::isSystem($role->name)) {
            return redirect()->route('roles.index')
                ->with('error', "System role {$role->name} cannot be deleted.");
        }

        if (User::where('role', $role->name)->exists()) {
            return redirect()->route('roles.index')
                ->with('error', "Cannot delete {$role->name} — it is assigned to users.");
        }

        $role->delete();

        return redirect()->route('roles.index')
            ->with('success', "Role {$role->name} deleted.");
    }

    /**
     * @return array{name: string, permissions: array<int, string>, error?: string}
     */
    private function validateRole(Request $request, ?Role $role = null): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'.($role ? ",{$role->id}" : '')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if ($validator->fails()) {
            return ['error' => $validator->errors()->first(), 'name' => '', 'permissions' => []];
        }

        $validated = $validator->validated();

        if ($role !== null && SystemRoles::isSystem($role->name) && $validated['name'] !== $role->name) {
            return ['error' => "System role {$role->name} cannot be renamed.", 'name' => $role->name, 'permissions' => $validated['permissions'] ?? []];
        }

        return ['name' => $validated['name'], 'permissions' => $validated['permissions'] ?? []];
    }

    /**
     * Permissions grouped for checkbox display: module access vs capabilities.
     *
     * @return Collection<string, Collection<int, Permission>>
     */
    private function groupedPermissions()
    {
        $modulePrefixes = ModuleAccess::prefixes();

        return Permission::orderBy('name')->get()
            ->groupBy(fn (Permission $p): string => in_array($p->name, $modulePrefixes, true) ? 'Module Access' : 'Capabilities');
    }
}
