<?php

namespace App\Enums;

enum LeadSource: string
{
    case ExcelList = 'excel_list';
    case Reference = 'reference';
    case WebsiteEnquiry = 'website_enquiry';
    case WalkIn = 'walk_in';
    case ExistingCustomer = 'existing_customer';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ExcelList => 'Excel list',
            self::Reference => 'Reference',
            self::WebsiteEnquiry => 'Website enquiry',
            self::WalkIn => 'Walk-in',
            self::ExistingCustomer => 'Existing customer',
            self::Other => 'Other',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
