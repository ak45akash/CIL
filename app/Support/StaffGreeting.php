<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Time-of-day greeting with the signed-in staff member's first name. */
final class StaffGreeting
{
    public static function for(string $name, ?CarbonInterface $at = null): string
    {
        $first = trim(explode(' ', trim($name))[0] ?? '');
        $hour = ($at ?? now())->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };

        return $first !== '' ? "{$greeting}, {$first}" : $greeting;
    }
}
