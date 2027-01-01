<?php

namespace App\Support\Health;

use App\Enums\StaffRole;
use App\Mail\PackageSecurityAlert;
use App\Models\System\PackageUpdateReport;
use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Twice a day (08:00 and 20:00 IST, from the existing scheduler) this checks
 * every production Composer package against Packagist: the latest stable
 * version and any security advisory that affects the installed version.
 *
 * The result is stored so the Super Admin health page can show the full list
 * with a "last checked" time even if Packagist is unreachable later. Nothing
 * is ever installed automatically. An email goes to Super Admins only when a
 * security advisory affects an installed version, and each advisory is
 * emailed about once, not on every check.
 */
class PackageUpdateChecker
{
    public function run(): PackageUpdateReport
    {
        try {
            $packages = $this->check();
        } catch (Throwable $e) {
            Log::warning('Package update check failed', ['error' => $e->getMessage()]);

            // Keep the previous good report visible; record the failure beside it.
            return PackageUpdateReport::create([
                'checked_at' => now(),
                'status' => 'failed',
                'packages' => PackageUpdateReport::latestReport()?->packages,
                'error' => $e->getMessage(),
            ]);
        }

        $report = PackageUpdateReport::create([
            'checked_at' => now(),
            'status' => 'ok',
            'packages' => $packages,
        ]);

        $this->alertSuperAdmins($report);

        return $report;
    }

    /** @return list<array<string, mixed>> */
    public function check(): array
    {
        $installed = $this->installedPackages();
        $advisories = $this->advisories(array_keys($installed));
        $latest = $this->latestVersions(array_keys($installed));

        $rows = [];
        foreach ($installed as $name => $info) {
            $current = $info['version'];
            $newest = $latest[$name] ?? null;
            $hits = array_values(array_filter(
                $advisories[$name] ?? [],
                fn (array $a) => self::versionMatches($current, (string) ($a['affectedVersions'] ?? '')),
            ));

            $rows[] = [
                'name' => $name,
                'direct' => $info['direct'],
                'current' => $current,
                'latest' => $newest,
                'update_available' => $newest !== null && version_compare(self::clean($newest), self::clean($current), '>'),
                'advisories' => array_map(fn (array $a) => [
                    'id' => $a['advisoryId'] ?? $a['remoteId'] ?? md5(json_encode($a)),
                    'title' => $a['title'] ?? 'Security advisory',
                    'severity' => $a['severity'] ?? null,
                    'link' => $a['link'] ?? null,
                    'cve' => $a['cve'] ?? null,
                    'affected' => $a['affectedVersions'] ?? null,
                ], $hits),
            ];
        }

        // Security problems first, then direct packages, then the rest by name.
        usort($rows, fn ($a, $b) => [empty($a['advisories']), ! $a['direct'], $a['name']]
            <=> [empty($b['advisories']), ! $b['direct'], $b['name']]);

        return $rows;
    }

    /** @return array<string, array{version: string, direct: bool}> */
    public function installedPackages(): array
    {
        $lock = json_decode((string) file_get_contents(base_path('composer.lock')), true);
        $json = json_decode((string) file_get_contents(base_path('composer.json')), true);
        $direct = array_keys($json['require'] ?? []);

        $installed = [];
        foreach ($lock['packages'] ?? [] as $package) {
            $installed[$package['name']] = [
                'version' => $package['version'],
                'direct' => in_array($package['name'], $direct, true),
            ];
        }

        return $installed;
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function advisories(array $names): array
    {
        $response = Http::timeout(30)->asForm()->post('https://packagist.org/api/security-advisories/', [
            'packages' => $names,
        ]);
        $response->throw();

        return $response->json('advisories') ?? [];
    }

    /** @return array<string, ?string> latest stable version per package */
    private function latestVersions(array $names): array
    {
        $responses = Http::pool(fn (Pool $pool) => collect($names)->map(
            fn (string $name) => $pool->as($name)->timeout(20)->get("https://repo.packagist.org/p2/{$name}.json")
        )->all());

        $latest = [];
        foreach ($names as $name) {
            $response = $responses[$name] ?? null;
            $versions = ($response && ! $response instanceof Throwable && $response->successful())
                ? ($response->json("packages.{$name}") ?? [])
                : [];

            $latest[$name] = collect($versions)
                ->pluck('version')
                ->first(fn ($v) => is_string($v) && ! preg_match('/-(dev|alpha|beta|rc|patch)/i', $v) && ! str_contains($v, 'dev-'));
        }

        return $latest;
    }

    private function alertSuperAdmins(PackageUpdateReport $report): void
    {
        $alreadyNotified = PackageUpdateReport::notifiedAdvisoryIds();
        $new = [];

        foreach ($report->packages ?? [] as $package) {
            foreach ($package['advisories'] ?? [] as $advisory) {
                if (! in_array($advisory['id'], $alreadyNotified, true)) {
                    $new[] = ['package' => $package['name'], 'current' => $package['current'], 'latest' => $package['latest']] + $advisory;
                }
            }
        }

        if ($new === []) {
            return; // All clear (or already reported): no email at all.
        }

        $superAdmins = User::role(StaffRole::SuperAdmin->value)->where('is_active', true)->get();
        foreach ($superAdmins as $superAdmin) {
            Mail::to($superAdmin->email)->send(new PackageSecurityAlert($superAdmin, $new, $report->checked_at));
        }

        $report->forceFill(['notified_advisory_ids' => array_column($new, 'id')])->save();
    }

    public static function clean(string $version): string
    {
        return ltrim(trim($version), 'vV');
    }

    /** Does $version fall inside a Composer-style constraint like ">=13.0.0,<13.46.0|<12.77.0"? */
    public static function versionMatches(string $version, string $constraint): bool
    {
        $version = self::clean($version);
        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        foreach (explode('|', $constraint) as $alternative) {
            if (trim($alternative) === '') {
                continue; // "||" between alternatives leaves an empty piece
            }
            $ok = true;
            foreach (preg_split('/[\s,]+/', trim($alternative)) ?: [] as $part) {
                $part = trim($part);
                if ($part === '' || $part === '*') {
                    continue;
                }
                if (! preg_match('/^(>=|<=|>|<|!=|==|=)?\s*v?(.+)$/', $part, $m)) {
                    $ok = false;
                    break;
                }
                $operator = $m[1] ?: '=';
                $target = trim($m[2]);
                // Wildcards like 13.* become a range check on the fixed prefix.
                if (str_contains($target, '*')) {
                    $prefix = rtrim(str_replace('*', '', $target), '.');
                    $matches = $prefix === '' || str_starts_with($version, $prefix.'.') || $version === $prefix;
                    $ok = $ok && ($operator === '!=' ? ! $matches : $matches);
                    continue;
                }
                $ok = $ok && version_compare($version, $target, $operator === '==' ? '=' : $operator);
            }
            if ($ok) {
                return true;
            }
        }

        return false;
    }
}
