<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case FollowUp = 'follow_up';
    case Interested = 'interested';
    case NotInterested = 'not_interested';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New / Not contacted',
            self::Contacted => 'Contacted',
            self::FollowUp => 'Follow-up',
            self::Interested => 'Interested',
            self::NotInterested => 'Not interested',
            self::Converted => 'Converted',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::Contacted => 'info',
            self::FollowUp => 'warning',
            self::Interested => 'primary',
            self::NotInterested => 'danger',
            self::Converted => 'success',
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
