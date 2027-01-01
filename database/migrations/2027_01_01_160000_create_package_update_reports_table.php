<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_update_reports', function (Blueprint $table) {
            $table->id();
            $table->timestamp('checked_at');
            $table->string('status', 20)->default('ok'); // ok | failed
            $table->json('packages')->nullable();
            $table->json('notified_advisory_ids')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_update_reports');
    }
};
