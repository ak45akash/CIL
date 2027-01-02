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

// Package updates + security advisories for the Super Admin health page.
// App timezone is Asia/Kolkata, so these are 08:00 and 20:00 IST. Emails go
// out only when a security advisory affects an installed version.
Schedule::command('cil:check-package-updates')->twiceDaily(8, 20)->name('package-update-check');

// Lead follow-up reminders: email the assigned Help Desk person when the
// follow-up time arrives. Each follow-up is emailed once.
Schedule::command('cil:send-lead-follow-up-reminders')->everyMinute()->name('lead-follow-up-reminders');
