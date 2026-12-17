<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens the company workspace. The company always comes from the signed-in
 * user's membership, never from the request. Runs before route model binding,
 * so bound records are already limited to this company.
 */
class SetCurrentCompany
{
    public function __construct(private Tenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenant->set(null);
        abort_if($request->user()->is_super_admin, 403, 'Super Admin accounts do not have a company workspace.');

        $company = $request->user()->currentCompany();
        if (! $company?->isActive()) {
            if ($request->expectsJson()) {
                abort(403, 'This company account is not active.');
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This company account is suspended. Please contact the administrator.']);
        }

        $this->tenant->set($company);
        View::share('company', $company);

        return $next($request);
    }
}
