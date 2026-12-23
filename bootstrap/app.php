<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\NoIndex;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        using: function (): void {
            Route::middleware('web')
                ->domain(config('platform.domain'))
                ->group(base_path('routes/web.php'));

            Route::domain(config('platform.domain'))
                ->group(base_path('vendor/laravel/passkeys/routes/routes.php'));

            // Public calendars: deliberately without the "web" group, so no session, no cookies
            // and no database writes, however many people open their door in the morning.
            Route::middleware(NoIndex::class)
                ->domain('{subdomain}.'.config('platform.domain'))
                ->group(base_path('routes/calendar.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => EnsureAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
