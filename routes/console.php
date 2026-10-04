<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// SLA at-risk / overdue notifications (needs `php artisan schedule:work`
// locally, or the cron entry for schedule:run in production)
Schedule::command('sla:notify')->everyFifteenMinutes()->withoutOverlapping();
