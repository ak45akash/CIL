<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Legacy codes: kuch 11-digit aur non-standard naam bhi hain, woh
        // jaise hain waise import honge — code column chauda karo.
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('code', 32)->change();
            $table->unsignedSmallInteger('sequence')->change();
        });
        Schema::table('certificate_daily_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('last_number')->change();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->char('code', 10)->change();
            $table->unsignedTinyInteger('sequence')->change();
        });
        Schema::table('certificate_daily_sequences', function (Blueprint $table) {
            $table->unsignedTinyInteger('last_number')->change();
        });
    }
};
