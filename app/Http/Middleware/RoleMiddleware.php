<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request,
                           Closure $next,
                           string ...$roles): Response
    {
        if (!auth()->check()) {
            // Only 'admin' authenticates via the separate email-based
            // /admin/login form. 'pic' and 'kepala_desa' authenticate via
            // the regular phone-based /login form, same as villagers (see
            // Auth\AuthController::login()) — routing them to admin.login
            // here would be a dead end, since that form takes email/password
            // and always redirects into an admin-only route afterward.
            if (in_array('admin', $roles)) {
                return redirect()->route('admin.login');
            }
            return redirect()->route('login');
        }

        if (!in_array(auth()->user()->role, $roles)) {
            if (auth()->user()->role === 'admin') {
                return redirect()->route(
                    'admin.tickets.index');
            }
            if (auth()->user()->role === 'pic' ||
                auth()->user()->role === 'kepala_desa') {
                return redirect()->route(
                    'pic.tickets.index');
            }
            return redirect()->route('chat.index');
        }

        return $next($request);
    }
}
