<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('leave:grant-annual-entitlements')
    ->daily()
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping(60)
    ->onOneServer();

Schedule::command('leave:send-backup-reminders')
    ->daily()
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping(60)
    ->onOneServer();

// D6: database queue on shared hosting. Cron must run `php artisan schedule:run` every minute.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
