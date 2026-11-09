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

        // In production every request arrives through Cloudflare Tunnel: the
        // cloudflared container forwards it over the private Docker network
        // and sets X-Forwarded-For (the visitor's real IP) + X-Forwarded-Proto
        // (https). Trust only private / loopback addresses — the web port is
        // not reachable from the internet (docker-compose.yml binds it to
        // 127.0.0.1), so nobody outside can fake these headers. Without this,
        // rate limits and audit-log IPs would all see one address, and
        // Laravel would build http:// links on the https:// site.
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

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
