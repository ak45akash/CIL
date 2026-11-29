<?php

namespace App\Support\Health;

/** Status: ok | warning | problem | unknown ("cannot be checked / not configured"). */
final class HealthResult
{
    public function __construct(
        public readonly string $group,
        public readonly string $label,
        public readonly string $status,
        public readonly string $message,
    ) {}

    public static function ok(string $group, string $label, string $message): self
    {
        return new self($group, $label, 'ok', $message);
    }

    public static function warning(string $group, string $label, string $message): self
    {
        return new self($group, $label, 'warning', $message);
    }

    public static function problem(string $group, string $label, string $message): self
    {
        return new self($group, $label, 'problem', $message);
    }

    public static function unknown(string $group, string $label, string $message): self
    {
        return new self($group, $label, 'unknown', $message);
    }
}
