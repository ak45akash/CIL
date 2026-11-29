<?php

namespace Database\Seeders;

use App\Models\Videography\VideographyField;
use Illuminate\Database\Seeder;

/**
 * Product Details fields from the reference screenshot (spec section 6).
 * Values in that screenshot were examples only; nothing is pre-filled.
 * Runs only when no fields exist; a Super Admin can change them later.
 */
class VideographyFieldsSeeder extends Seeder
{
    public function run(): void
    {
        if (VideographyField::exists()) {
            return;
        }

        $fields = [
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

        foreach ($fields as $i => [$key, $label, $type, $unit]) {
            VideographyField::create(['key' => $key, 'label' => $label, 'type' => $type, 'unit' => $unit, 'is_public' => true, 'is_active' => true, 'sort' => ($i + 1) * 10]);
        }
    }
}
