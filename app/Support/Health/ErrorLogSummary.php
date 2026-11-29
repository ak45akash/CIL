<?php

namespace App\Support\Health;

/** Summarises recent errors from the local log file, with sensitive details redacted. */
class ErrorLogSummary
{
    private const TAIL_BYTES = 1024 * 1024;

    /** @return array{count: int, messages: array<string, int>}|null null when there is no local log file */
    public function lastDay(): ?array
    {
        $file = $this->logFile();

        if ($file === null) {
            return null;
        }

        $handle = @fopen($file, 'rb');
        if (! $handle) {
            return null;
        }

        $size = filesize($file) ?: 0;
        fseek($handle, max(0, $size - self::TAIL_BYTES));
        $chunk = (string) stream_get_contents($handle);
        fclose($handle);

        $since = now()->subDay();
        $messages = [];
        $count = 0;

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $chunk, $matches, PREG_SET_ORDER);

        foreach ($matches as [, $time, , $message]) {
            if (strtotime($time) < $since->timestamp) {
                continue;
            }

            $count++;
            $message = preg_replace('/\s*\{.*$/', '', $message); // drop the JSON context/stack
            $key = HealthChecks::redact(mb_substr(trim((string) $message), 0, 140));
            $messages[$key] = ($messages[$key] ?? 0) + 1;
        }

        arsort($messages);

        return ['count' => $count, 'messages' => $messages];
    }

    private function logFile(): ?string
    {
        $channel = config('logging.default');
        $channels = $channel === 'stack' ? (array) config('logging.channels.stack.channels') : [$channel];

        foreach ($channels as $name) {
            $config = config("logging.channels.{$name}");
            $driver = $config['driver'] ?? null;

            if ($driver === 'single' && is_file($config['path'])) {
                return $config['path'];
            }

            if ($driver === 'daily') {
                $path = preg_replace('/\.log$/', '-'.now()->format('Y-m-d').'.log', $config['path']);
                if (is_file($path)) {
                    return $path;
                }
            }
        }

        return null;
    }
}
