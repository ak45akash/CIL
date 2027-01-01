<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // IDs are file names in any format now (no YYYYMMDDNN requirement),
        // so the code columns must hold a full file name. Existing rows are
        // untouched; this only widens the columns.
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('code', 191)->change();
        });
        Schema::table('certificate_aliases', function (Blueprint $table) {
            $table->string('alias', 191)->change();
        });
        Schema::table('videography_items', function (Blueprint $table) {
            $table->string('video_code', 191)->change();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('code', 32)->change();
        });
        Schema::table('certificate_aliases', function (Blueprint $table) {
            $table->string('alias', 64)->change();
        });
        Schema::table('videography_items', function (Blueprint $table) {
            $table->string('video_code', 32)->change();
        });
    }
};
