<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'     => \App\Http\Middleware\RoleMiddleware::class,
            'throttle' => \App\Http\Middleware\CustomThrottle::class,
        ]);

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Needs the session, so it goes in the web group (after StartSession)
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);

        // Laravel's built-in `auth` middleware runs before our custom `role`
        // middleware and redirects guests to route('login') by default.
        // Send staff-area guests (admin + PIC dashboards) to the staff portal
        // and everyone else to the general villager login.
        $middleware->redirectGuestsTo(function ($request) {
            return $request->is('admin/*', 'pic/*') ? route('admin.login') : route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
