<?php

namespace App\Enums;

/** CIL's two sub-firms. One lead can be contacted as either, separately. */
enum SubFirm: string
{
    case CilIndia = 'cil_india';
    case Smj = 'smj';

    public function label(): string
    {
        return match ($this) {
            self::CilIndia => 'CIL India',
            self::Smj => 'SMJ',
        };
    }

    /** @return array<string, string> value => label, for selects and filters */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
