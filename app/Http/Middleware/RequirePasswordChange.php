<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends users with a temporary password to their account page until they change it. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->must_change_password && ! $request->routeIs('app.account', 'admin.profile')) {
            return redirect()->route($request->user()->is_super_admin ? 'admin.profile' : 'app.account')
                ->with('warning', 'Please set your own password to continue.');
        }

        return $next($request);
    }
}
