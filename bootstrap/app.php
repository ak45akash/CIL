<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Staff sign in through the Filament panel; there is no public account area.
        $middleware->redirectGuestsTo('/admin/login');
        // Global (runs before routing) so old addresses that match no route can still redirect.
        $middleware->append(\App\Http\Middleware\RedirectLegacyLinks::class);
        $middleware->alias(['records.live' => \App\Http\Middleware\EnsureRecordsAreLive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
