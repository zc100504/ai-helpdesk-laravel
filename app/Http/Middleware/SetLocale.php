<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Applies the villager's chosen language (stored in the session by
 * LanguageController) to the request, so server-rendered output —
 * <html lang>, the ticket's language column — matches what lang.js
 * shows client-side. Defaults to Indonesian, same as lang.js.
 */
class SetLocale
{
    public const SUPPORTED = ['en', 'id'];
    public const DEFAULT   = 'id';

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', self::DEFAULT);

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : self::DEFAULT);

        return $next($request);
    }
}
