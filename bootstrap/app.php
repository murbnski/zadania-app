<?php

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->throttleApi();

        // Ends a user's other sessions when their password changes.
        $middleware->authenticateSessions();

        $middleware->alias(['active' => EnsureUserIsActive::class]);

        // Thumbnails and films in the player are parts of a page. After a redirect Laravel would
        // remember their address and open the bare file after the login, so they get 401 instead.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*')
                || $request->routeIs('cmp.thumbnail')
                || $request->header('Sec-Fetch-Dest') === 'video'
                    ? null
                    : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
