<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** /styleguide is open outside production, and staff-only in production. */
class StyleguideAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()
            && ! $request->user()?->hasPermissionTo(Permission::AccessAdminPanel->value)) {
            abort(404);
        }

        return $next($request);
    }
}
