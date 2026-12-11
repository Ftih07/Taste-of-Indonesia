<?php

use Illuminate\Support\Facades\Schedule;

// Production needs one cron entry: * * * * * php artisan schedule:run (see docs/DEPLOY-CPANEL.md).
// Overlap locks expire after a few minutes: a run killed midway (host limits,
// restart) would otherwise hold the lock for 24 hours and leave cards on hold.
Schedule::command('orders:expire-unpaid')->hourly()->withoutOverlapping(30);
Schedule::command('orders:expire-unaccepted')->everyFifteenMinutes()->withoutOverlapping(10);

// Housekeeping: old traffic logs (TrafficLog::prunable), expired reset tokens, old failed jobs.
Schedule::command('model:prune')->daily();
Schedule::command('auth:clear-resets')->daily();
Schedule::command('queue:prune-failed --hours=720')->daily();

// Last, because it runs for up to ~50 seconds of the minute.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3 --backoff=60')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->when(fn () => (bool) config('queue.worker_via_scheduler'));

// Demo sites only (APP_DEMO=true): back to fresh demo data every night.
Schedule::command('demo:reset')->dailyAt('04:00')->when(fn () => (bool) config('app.demo'));
