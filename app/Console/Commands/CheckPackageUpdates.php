<?php

namespace App\Console\Commands;

use App\Support\Health\PackageUpdateChecker;
use Illuminate\Console\Command;

class CheckPackageUpdates extends Command
{
    protected $signature = 'cil:check-package-updates';

    protected $description = 'Check Composer packages for updates and security advisories (Super Admin health page; emails only on a security issue)';

    public function handle(PackageUpdateChecker $checker): int
    {
        $report = $checker->run();

        if ($report->status !== 'ok') {
            $this->warn('Package check failed, previous report kept: '.$report->error);

            return self::SUCCESS; // A Packagist outage must not look like a site failure.
        }

        $issues = collect($report->packages)->sum(fn ($p) => count($p['advisories'] ?? []));
        $updates = collect($report->packages)->where('update_available', true)->count();
        $this->info("Checked {$report->checked_at}: ".count($report->packages)." packages, {$updates} updates available, {$issues} security advisories affecting installed versions.");

        return self::SUCCESS;
    }
}
