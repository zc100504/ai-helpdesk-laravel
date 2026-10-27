<?php

namespace App\Providers;

use App\Models\Conversation;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login, register (Auth::login) and remember-me all fire Login —
        // guest chats from this browser session move to the account.
        Event::listen(Login::class, fn (Login $event) => Conversation::claimSessionChats($event->user));

        // Staff pages (Indonesian) — developer-only EN toggle in layouts/staff.
        // ?lang=en|id is kept in the session; every staff view gets $lang.
        View::composer(['layouts.staff', 'admin.*', 'pic.*', 'notifications.index'], function ($view) {
            if (in_array(request('lang'), ['id', 'en'], true)) {
                session(['adminLang' => request('lang')]);
            }
            $view->with('lang', session('adminLang', 'id'));
        });
    }
}
