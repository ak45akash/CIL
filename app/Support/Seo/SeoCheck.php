<?php

namespace App\Support\Seo;

/** One explained SEO check. Status: pass | warn | fail | info (info is not counted). */
final class SeoCheck
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $status,
        public readonly string $message,
    ) {}

    public static function pass(string $key, string $label, string $message): self
    {
        return new self($key, $label, 'pass', $message);
    }

    public static function warn(string $key, string $label, string $message): self
    {
        return new self($key, $label, 'warn', $message);
    }

    public static function fail(string $key, string $label, string $message): self
    {
        return new self($key, $label, 'fail', $message);
    }

    public static function info(string $key, string $label, string $message): self
    {
        return new self($key, $label, 'info', $message);
    }
}
