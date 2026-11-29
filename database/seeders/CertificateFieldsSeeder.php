<?php

namespace Database\Seeders;

use App\Models\Certificates\CertificateField;
use Illuminate\Database\Seeder;

/**
 * Starter list of certificate details, based on the product details in the
 * reference screenshot. CIL must confirm the real fields; a Super Admin can
 * rename, hide, reorder or add fields. Runs only when no fields exist.
 */
class CertificateFieldsSeeder extends Seeder
{
    public function run(): void
    {
        if (CertificateField::exists()) {
            return;
        }

        $fields = [
            ['article', 'Article', 'text', null, true],
            ['description', 'Description', 'textarea', null, true],
            ['metal', 'Metal', 'text', null, true],
            ['karat', 'Karat', 'text', null, true],
            ['gross_weight', 'Gross weight', 'number', 'g', true],
            ['carat_weight', 'Carat weight', 'number', 'ct', true],
            ['shape', 'Shape', 'text', null, true],
            ['color', 'Colour', 'text', null, true],
            ['clarity', 'Clarity', 'text', null, true],
            ['cut', 'Cut', 'text', null, true],
            ['polish', 'Polish', 'text', null, true],
            ['symmetry', 'Symmetry', 'text', null, true],
            ['fluorescence', 'Fluorescence', 'text', null, true],
            ['measurements', 'Measurements', 'text', 'mm', true],
            ['comments', 'Comments', 'textarea', null, true],
            ['client_name', 'Client / jeweller', 'text', null, false],
        ];

        foreach ($fields as $i => [$key, $label, $type, $unit, $public]) {
            CertificateField::create(['key' => $key, 'label' => $label, 'type' => $type, 'unit' => $unit, 'is_public' => $public, 'is_active' => true, 'sort' => ($i + 1) * 10]);
        }
    }
}
