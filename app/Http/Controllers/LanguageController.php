<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Stores the chosen UI language in the session. Called in the background
 * by public/js/lang-sync.js (JSON, no reload) whenever the villager uses
 * the EN/ID toggle; lang.js has already switched the page client-side.
 */
class LanguageController extends Controller
{
    public function switch(Request $request, string $lang)
    {
        // Route constraint already limits $lang to en|id
        $request->session()->put('locale', $lang);
        app()->setLocale($lang);

        return $request->expectsJson()
            ? response()->json(['locale' => $lang])
            : back();
    }
}
