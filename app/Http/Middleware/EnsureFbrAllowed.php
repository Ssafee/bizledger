<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The Super Admin decides which companies can use the FBR integration. */
class EnsureFbrAllowed
{
    public function __construct(private Tenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->tenant->company()->fbr_allowed, 403);

        return $next($request);
    }
}
