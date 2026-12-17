<?php

use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SetCurrentCompany;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The company must be known before route models are looked up.
        $middleware->prependToPriorityList(SubstituteBindings::class, SetCurrentCompany::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureSuperAdmin::class);
        $middleware->redirectUsersTo('/home');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never keep FBR tokens in the session after a failed form.
        $exceptions->dontFlash(['sandbox_token', 'production_token']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
