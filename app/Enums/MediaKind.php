<?php

namespace App\Enums;

enum MediaKind: string
{
    case Image = 'image';
    case Video = 'video';
    case Pdf = 'pdf';

    public function label(): string
    {
        return config("media.kinds.{$this->value}.label", ucfirst($this->value));
    }

    /** @return array<string, string> mime => extension */
    public function mimes(): array
    {
        return config("media.kinds.{$this->value}.mimes", []);
    }

    public static function fromMime(string $mime): ?self
    {
        foreach (self::cases() as $kind) {
            if (array_key_exists($mime, $kind->mimes())) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * Configured limit, capped by what PHP on this server will actually
     * accept over HTTP. In the console (legacy import, seeders) there is no
     * HTTP upload, so the php.ini upload caps must not apply — CLI php.ini
     * often says 2M, which would reject every legacy video/original.
     */
    public function maxBytes(): int
    {
        $configured = (int) config("media.kinds.{$this->value}.max_mb", 10) * 1024 * 1024;

        if (app()->runningInConsole()) {
            return $configured;
        }

        return min($configured, self::serverUploadLimitBytes() ?: PHP_INT_MAX);
    }

    public function publicByDefault(): bool
    {
        return (bool) config("media.kinds.{$this->value}.public_by_default", false);
    }

    public static function serverUploadLimitBytes(): int
    {
        $limits = array_filter([
            self::iniBytes((string) ini_get('upload_max_filesize')),
            self::iniBytes((string) ini_get('post_max_size')),
        ]);

        return $limits ? min($limits) : 0;
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
