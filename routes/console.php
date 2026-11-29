<?php

use App\Support\Health\HealthChecks;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
| Requires one cron entry on the server:
|   * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
*/

// Lets the health page confirm the scheduler is actually running.
Schedule::call(fn () => Cache::forever(HealthChecks::HEARTBEAT_KEY, now()->timestamp))
    ->everyMinute()
    ->name('health-heartbeat');

// Keep the audit log to the retention set in config/activitylog.php (365 days).
Schedule::command('activitylog:clean --force')->dailyAt('03:15');

// Forget failed-job records older than 30 days.
Schedule::command('queue:prune-failed --hours=720')->daily();
