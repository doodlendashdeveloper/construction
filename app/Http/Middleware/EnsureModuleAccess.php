<?php

namespace App\Http\Middleware;

use App\Support\ModuleAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module-level permission gate backed by the role's assigned permissions.
 * Data scoping (project/site isolation) is enforced inside controllers;
 * this middleware only blocks users whose role lacks the module permission.
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = (string) $request->route()?->getName();
        $permission = ModuleAccess::permissionFor($routeName);

        abort_if($permission !== null && ! $request->user()?->canAccessPermission($permission), 403);

        return $next($request);
    }
}
