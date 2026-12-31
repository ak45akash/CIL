<?php

namespace App\Support\Health;

use App\Enums\MediaKind;
use App\Support\Media\MediaInspector;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Throwable;

/**
 * Real checks only. Anything that cannot be measured reliably reports
 * "unknown" with the reason. Nothing here invents uptime or health scores.
 */
class HealthChecks
{
    public const HEARTBEAT_KEY = 'health:scheduler-heartbeat';

    /** @return list<HealthResult> */
    public function run(): array
    {
        $results = [];

        foreach (['application', 'performance', 'ssl', 'database', 'storage', 'cache', 'scheduler', 'queue', 'errors', 'mail', 'media', 'backups'] as $check) {
            try {
                array_push($results, ...$this->{$check}());
            } catch (Throwable $e) {
                $results[] = HealthResult::problem(ucfirst($check), 'Check failed', self::redact($e->getMessage()));
            }
        }

        return $results;
    }

    /** @param list<HealthResult> $results */
    public static function summary(array $results): array
    {
        return collect($results)->countBy('status')->all() + ['ok' => 0, 'warning' => 0, 'problem' => 0, 'unknown' => 0];
    }

    private function application(): array
    {
        $production = app()->isProduction();
        $url = (string) config('app.url');
        $results = [
            HealthResult::ok('Application', 'Versions', 'PHP '.PHP_VERSION.', Laravel '.app()->version().'.'),
            HealthResult::ok('Application', 'Environment', 'Running as “'.app()->environment().'”.'),
        ];

        $results[] = blank(config('app.key'))
            ? HealthResult::problem('Application', 'App key', 'APP_KEY is not set. Sessions and encryption will not work.')
            : HealthResult::ok('Application', 'App key', 'Set.');

        $results[] = match (true) {
            $production && config('app.debug') => HealthResult::problem('Application', 'Debug mode', 'Debug mode is ON in production. Error pages can reveal internal details. Set APP_DEBUG=false.'),
            config('app.debug') => HealthResult::ok('Application', 'Debug mode', 'On (fine outside production).'),
            default => HealthResult::ok('Application', 'Debug mode', 'Off.'),
        };

        $results[] = match (true) {
            str_starts_with($url, 'https://') => HealthResult::ok('Application', 'HTTPS', 'The site address uses https.'),
            $production => HealthResult::problem('Application', 'HTTPS', "APP_URL is {$url}. Production must use https://."),
            default => HealthResult::ok('Application', 'HTTPS', 'Not using https (fine for local development).'),
        };

        if ($production) {
            $results[] = config('session.secure')
                ? HealthResult::ok('Application', 'Secure cookies', 'Session cookies are sent over HTTPS only.')
                : HealthResult::warning('Application', 'Secure cookies', 'Set SESSION_SECURE_COOKIE=true so session cookies are only sent over HTTPS.');
        }

        $missing = array_values(array_filter(['gd', 'intl', 'exif', 'fileinfo', 'mbstring', 'pdo_mysql', 'zip'], fn ($ext) => ! extension_loaded($ext)));
        $results[] = $missing
            ? HealthResult::warning('Application', 'PHP extensions', 'Missing: '.implode(', ', $missing).'.')
            : HealthResult::ok('Application', 'PHP extensions', 'All required extensions are installed.');

        return $results;
    }

    private function performance(): array
    {
        $started = microtime(true);
        DB::selectOne('select 1 as ok');
        $ms = (int) round((microtime(true) - $started) * 1000);
        $results = [HealthResult::ok('Performance', 'Response check', "Application and database responded in {$ms} ms.")];

        $uptime = @file_get_contents('/proc/uptime');
        if ($uptime !== false && preg_match('/^(\d+)/', $uptime, $m)) {
            $days = intdiv((int) $m[1], 86400);
            $hours = intdiv(((int) $m[1]) % 86400, 3600);
            $results[] = HealthResult::ok('Performance', 'Server uptime', "{$days} day(s), {$hours} hour(s) since the server last restarted.");
        } else {
            $results[] = HealthResult::unknown('Performance', 'Server uptime', 'Not reported by this hosting.');
        }

        return $results;
    }

    private function ssl(): array
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (! $host || ! str_starts_with((string) config('app.url'), 'https://')) {
            return [HealthResult::unknown('SSL', 'Certificate expiry', 'Site address is not https, so there is no certificate to check.')];
        }

        $context = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false]]);
        $client = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 3, STREAM_CLIENT_CONNECT, $context);
        if ($client === false) {
            return [HealthResult::unknown('SSL', 'Certificate expiry', 'Could not connect to check the certificate.')];
        }
        $params = stream_context_get_params($client);
        fclose($client);
        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        $info = $cert ? openssl_x509_parse($cert) : false;
        if (! $info || empty($info['validTo_time_t'])) {
            return [HealthResult::unknown('SSL', 'Certificate expiry', 'Certificate details could not be read.')];
        }
        $days = (int) floor(($info['validTo_time_t'] - time()) / 86400);
        $date = date('d M Y', $info['validTo_time_t']);
        $text = "Expires {$date} ({$days} day(s) left).";

        return [match (true) {
            $days < 0 => HealthResult::problem('SSL', 'Certificate expiry', $text.' It has expired.'),
            $days < 14 => HealthResult::warning('SSL', 'Certificate expiry', $text.' Renew soon.'),
            default => HealthResult::ok('SSL', 'Certificate expiry', $text),
        }];
    }

    private function cache(): array
    {
        try {
            $key = 'health:probe:'.Str::random(8);
            Cache::put($key, 'ok', 10);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);

            return [$ok
                ? HealthResult::ok('Cache', 'Cache store', 'Working ('.config('cache.default').').')
                : HealthResult::problem('Cache', 'Cache store', 'A test value could not be read back.')];
        } catch (Throwable) {
            return [HealthResult::problem('Cache', 'Cache store', 'Not working.')];
        }
    }

    private function database(): array
    {
        $started = microtime(true);
        $version = DB::selectOne('select version() as v')->v ?? 'unknown';
        $ms = (int) round((microtime(true) - $started) * 1000);

        $results = [HealthResult::ok('Database', 'Connection', "Connected ({$version}, {$ms} ms).")];

        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
            $pending = array_diff(array_keys($files), $migrator->getRepository()->getRan());
            $results[] = $pending
                ? HealthResult::problem('Database', 'Migrations', count($pending).' database update(s) not applied. Run `php artisan migrate --force` on deploy.')
                : HealthResult::ok('Database', 'Migrations', 'Up to date.');
        } catch (Throwable) {
            $results[] = HealthResult::unknown('Database', 'Migrations', 'Could not be checked.');
        }

        try {
            $size = DB::selectOne('select coalesce(sum(data_length + index_length), 0) as bytes from information_schema.tables where table_schema = database()')->bytes ?? 0;
            $results[] = HealthResult::ok('Database', 'Database size', Number::fileSize((int) $size, precision: 1).'.');
        } catch (Throwable) {
            $results[] = HealthResult::unknown('Database', 'Database size', 'Could not be measured.');
        }

        $counts = [];
        foreach (['certificates' => 'Certificates', 'videography_items' => 'Videos', 'media_files' => 'Media files'] as $table => $label) {
            if (Schema::hasTable($table)) {
                $counts[] = $label.': '.number_format(DB::table($table)->count());
            }
        }
        if ($counts) {
            $results[] = HealthResult::ok('Database', 'Records', implode(' · ', $counts).'.');
        }

        return $results;
    }

    private function storage(): array
    {
        $results = [];
        $disk = config('media.disk');

        try {
            $probe = '.health/'.Str::random(12);
            Storage::disk($disk)->put($probe, 'ok');
            $readBack = Storage::disk($disk)->get($probe);
            Storage::disk($disk)->delete($probe);
            $results[] = $readBack === 'ok'
                ? HealthResult::ok('Storage', 'Media storage', 'Writable.')
                : HealthResult::problem('Storage', 'Media storage', 'A test file could not be read back.');
        } catch (Throwable) {
            $results[] = HealthResult::problem('Storage', 'Media storage', 'Not writable. Uploads will fail.');
        }

        foreach (['Logs' => storage_path('logs'), 'Cache & views' => storage_path('framework')] as $label => $path) {
            $results[] = is_writable($path)
                ? HealthResult::ok('Storage', $label, 'Writable.')
                : HealthResult::problem('Storage', $label, 'Not writable.');
        }

        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        if ($free === false || $total === false || $total <= 0) {
            $results[] = HealthResult::unknown('Storage', 'Free space', 'The server does not report disk space (common on shared hosting). Check the hosting control panel.');
        } else {
            $percent = (int) round($free / $total * 100);
            $text = Number::fileSize($free, precision: 1).' free ('.$percent.'%).';
            $results[] = match (true) {
                $free < 1024 ** 3 || $percent < 5 => HealthResult::problem('Storage', 'Free space', $text.' Uploads may soon fail.'),
                $free < 5 * 1024 ** 3 || $percent < 15 => HealthResult::warning('Storage', 'Free space', $text.' Getting low.'),
                default => HealthResult::ok('Storage', 'Free space', $text),
            };
        }

        $inode = null;
        if (function_exists('exec')) {
            $out = [];
            @exec('df -i '.escapeshellarg(storage_path()).' 2>/dev/null | tail -1', $out);
            if (! empty($out[0]) && preg_match('/\s(\d+)\s+(\d+)\s+(\d+)\s+(\d+)%/', $out[0], $m)) {
                $inode = [(int) $m[2], (int) $m[3], (int) $m[4]];
            }
        }
        $results[] = $inode
            ? HealthResult::ok('Storage', 'File count (inodes)', number_format($inode[0]).' used, '.number_format($inode[1]).' free ('.$inode[2].'% used). Note: this is the whole server disk; the hosting plan limit is in the control panel.')
            : HealthResult::unknown('Storage', 'File count (inodes)', 'Not reported here. Check the hosting control panel.');

        return $results;
    }

    private function scheduler(): array
    {
        $last = Cache::get(self::HEARTBEAT_KEY);

        if ($last === null) {
            return [HealthResult::unknown('Scheduler (cron)', 'Scheduled tasks', 'No sign of the scheduler yet. On the server, add a cron entry running `php artisan schedule:run` every minute.')];
        }

        $minutes = (int) floor((now()->timestamp - (int) $last) / 60);

        return [$minutes <= 5
            ? HealthResult::ok('Scheduler (cron)', 'Scheduled tasks', "Last ran {$minutes} minute(s) ago.")
            : HealthResult::warning('Scheduler (cron)', 'Scheduled tasks', "Last ran {$minutes} minutes ago. The cron entry may have stopped.")];
    }

    private function queue(): array
    {
        $connection = config('queue.default');
        $results = [];

        if ($connection === 'sync') {
            $results[] = HealthResult::unknown('Queue', 'Background worker', 'Not configured: background jobs run immediately during the request.');
        } elseif ($connection === 'database' && Schema::hasTable('jobs')) {
            $pending = DB::table('jobs')->count();
            $oldest = DB::table('jobs')->min('available_at');
            $ageMinutes = $oldest ? (int) floor((now()->timestamp - $oldest) / 60) : 0;

            $results[] = match (true) {
                $pending === 0 => HealthResult::ok('Queue', 'Background worker', 'No jobs waiting.'),
                $ageMinutes > 15 => HealthResult::warning('Queue', 'Background worker', "{$pending} job(s) waiting, the oldest for {$ageMinutes} minutes. A queue worker may not be running."),
                default => HealthResult::ok('Queue', 'Background worker', "{$pending} job(s) waiting."),
            };

            if (! config('media.process_async')) {
                $results[] = HealthResult::ok('Queue', 'Media processing', 'Runs during upload (MEDIA_PROCESS_ASYNC=false), so no worker is needed for media.');
            }
        } else {
            $results[] = HealthResult::unknown('Queue', 'Background worker', "Queue driver “{$connection}” cannot be inspected from here.");
        }

        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->count();
            $recent = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();
            $results[] = $failed === 0
                ? HealthResult::ok('Queue', 'Failed jobs', 'None.')
                : HealthResult::warning('Queue', 'Failed jobs', "{$failed} failed job(s), {$recent} in the last 24 hours. A developer can retry them with `php artisan queue:retry all`.");
        }

        return $results;
    }

    private function errors(): array
    {
        $summary = (new ErrorLogSummary)->lastDay();

        if ($summary === null) {
            return [HealthResult::unknown('Errors', 'Error log', 'The log is not stored in a local file, so it cannot be summarised here.')];
        }

        if ($summary['count'] === 0) {
            return [HealthResult::ok('Errors', 'Errors in the last 24 hours', 'None logged.')];
        }

        $top = collect($summary['messages'])->map(fn ($count, $message) => "{$count}× {$message}")->take(5)->implode(' | ');

        return [HealthResult::warning('Errors', 'Errors in the last 24 hours', "{$summary['count']} logged. Most frequent: {$top}")];
    }

    private function mail(): array
    {
        $mailer = config('mail.default');

        return [in_array($mailer, ['log', 'array'], true)
            ? HealthResult::unknown('Email', 'Outgoing email', "Not configured: emails are written to the log (“{$mailer}”) instead of being sent. Enquiry notifications will not arrive.")
            : HealthResult::ok('Email', 'Outgoing email', "Configured (“{$mailer}”, from ".config('mail.from.address').'). Delivery itself is not tested here.')];
    }

    private function media(): array
    {
        $inspector = app(MediaInspector::class);
        $limit = MediaKind::serverUploadLimitBytes();
        $videoWanted = (int) config('media.kinds.video.max_mb') * 1024 * 1024;

        return [
            $limit === 0
                ? HealthResult::unknown('Media', 'Upload limit', 'PHP does not report an upload limit.')
                : ($limit < $videoWanted
                    ? HealthResult::warning('Media', 'Upload limit', 'The server accepts uploads up to '.Number::fileSize($limit).', below the '.Number::fileSize($videoWanted).' allowed for videos. Large videos will be refused.')
                    : HealthResult::ok('Media', 'Upload limit', 'Up to '.Number::fileSize($limit).'.')),
            $inspector->ffprobeAvailable() && $inspector->ffmpegAvailable()
                ? HealthResult::ok('Media', 'FFmpeg', 'Available: video durations and poster frames are extracted.')
                : HealthResult::unknown('Media', 'FFmpeg', 'Not installed: videos are stored as uploaded, without duration or poster frames.'),
            ($failed = \App\Models\Media\MediaFile::where('processing_status', 'failed')->count()) > 0
                ? HealthResult::warning('Media', 'Processing failures', "{$failed} file(s) failed processing. The originals are safe; see the media library “Processing: Failed” filter.")
                : HealthResult::ok('Media', 'Processing failures', 'None.'),
        ];
    }

    private function backups(): array
    {
        return [HealthResult::unknown('Backups', 'Backups', 'Not configured in the application. Confirm the hosting backup schedule and test a restore before launch.')];
    }

    public static function redact(string $text): string
    {
        $text = str_replace([base_path(), storage_path(), (string) config('filesystems.disks.media.root')], '[app]', $text);

        return (string) preg_replace(
            ['/[\w.+-]+@[\w-]+\.[\w.-]+/', '#(/[\w.\-]+){2,}#', '/\b\d{1,3}(\.\d{1,3}){3}\b/', '/\b[a-f0-9]{24,}\b/i', "/'[^']{20,}'/"],
            ['[email]', '[path]', '[ip]', '[token]', "'[value]'"],
            $text,
        );
    }
}
