<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * Render the read-only permission catalogue, grouped by module.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->canAccessPermission('permissions.'), 403);

        $permissions = Permission::orderBy('name')->get()
            ->groupBy(fn (Permission $p): string => Str::before($p->name, '.'));

        return view('permissions.index', [
            'permissions' => $permissions,
        ]);
    }
}
