<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('firm_name');
            $table->string('phone', 32);
            // Digits-only form used to spot the same number written differently.
            $table->string('phone_normalized', 32)->unique();
            $table->string('email')->nullable();
            $table->string('city')->nullable()->index();
            $table->string('state')->nullable()->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Each sub-firm (CIL India / SMJ) contacts a lead separately, with
        // its own status and follow-up. One row per lead per sub-firm.
        Schema::create('lead_firm_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('firm', 32);
            $table->string('status', 32)->default('new')->index();
            $table->dateTime('follow_up_at')->nullable()->index();
            $table->dateTime('follow_up_reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['lead_id', 'firm']);
        });

        Schema::create('lead_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('firm', 32)->default('cil_india')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_comments');
        Schema::dropIfExists('lead_firm_states');
        Schema::dropIfExists('leads');
    }
};
