<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-certificate Terms & Conditions override. Empty = the site-wide
        // default from Site settings (certificate_terms), mirroring videography.
        Schema::table('certificates', function (Blueprint $table) {
            $table->text('terms')->nullable()->after('report_public');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn('terms');
        });
    }
};
