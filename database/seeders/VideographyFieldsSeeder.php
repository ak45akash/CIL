<?php

namespace Database\Seeders;

use App\Models\Videography\VideographyField;
use Illuminate\Database\Seeder;

/**
 * Product Details fields exactly as the old cilindia.in video result
 * showed them (search.php template): Video ID is the video code itself,
 * then these fifteen fields in this order, nothing extra.
 * Runs only when no fields exist; SiteContentV6Seeder re-aligns them.
 */
class VideographyFieldsSeeder extends Seeder
{
    /** @var list<array{string, string, string, ?string}> key, label, type, unit */
    public const FIELDS = [
        ['article', 'Article', 'text', null],
        ['certification_id', 'Certification ID', 'text', null],
        ['certification_lab', 'Certification Lab', 'text', null],
        ['metal', 'Metal', 'text', null],
        ['firm_name', 'Firm Name', 'text', null],
        ['gross_weight', 'Gross Weight', 'number', 'g'],
        ['carat_weight', 'Carat Weight', 'number', null],
        ['karat', 'Karat', 'text', null],
        ['color', 'Color', 'text', null],
        ['clarity', 'Clarity', 'text', null],
        ['cut', 'Cut', 'text', null],
        ['shape', 'Shape', 'text', null],
        ['polish', 'Polish', 'text', null],
        ['symmetry', 'Symmetry', 'text', null],
        ['fluorescence', 'Fluorescence', 'text', null],
    ];

    public function run(): void
    {
        if (VideographyField::exists()) {
            return;
        }

        $fields = self::FIELDS;

        foreach ($fields as $i => [$key, $label, $type, $unit]) {
            VideographyField::create(['key' => $key, 'label' => $label, 'type' => $type, 'unit' => $unit, 'is_public' => true, 'is_active' => true, 'sort' => ($i + 1) * 10]);
        }
    }
}
