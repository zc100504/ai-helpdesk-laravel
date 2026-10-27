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
            // Staff (admin, pic, kepala_desa) sign in via the staff portal
            // /admin/login (phone or email); villagers via /login
            if (array_intersect(['admin', 'pic', 'kepala_desa'], $roles)) {
                return redirect()->route('admin.login');
            }
            return redirect()->route('login');
        }

        // Deactivation deletes the DB sessions; this catches anything left
        if (!auth()->user()->isActive()) {
            $staff = auth()->user()->role !== 'villager';
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route($staff ? 'admin.login' : 'login');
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
