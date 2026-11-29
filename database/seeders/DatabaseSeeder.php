<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(SitePagesSeeder::class);
        $this->call(CertificateFieldsSeeder::class);
        $this->call(VideographyFieldsSeeder::class);

        if (app()->environment('local')) {
            $this->call(LocalDemoStaffSeeder::class);
        }
    }
}
