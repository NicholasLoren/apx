<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify's sign-up and "forgot password" posts send an email to any address typed
 * in; they get the `account-email` rate limit (FortifyServiceProvider). Fortify
 * registers those routes itself, so the limit is applied here by route name.
 */
class ThrottleAccountEmails
{
    public function __construct(private ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && $request->routeIs('register.store', 'password.email')) {
            return $this->throttle->handle($request, $next, 'account-email');
        }

        return $next($request);
    }
}
