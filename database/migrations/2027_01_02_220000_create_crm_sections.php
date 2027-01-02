<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('source', 32)->default('excel_list')->index()->after('priority');
        });

        Schema::create('crm_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('firm', 32)->nullable()->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('due_at')->nullable()->index();
            $table->string('priority', 16)->default('medium')->index();
            $table->string('status', 16)->default('pending')->index();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_calls_meetings', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->default('call')->index();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('firm', 32)->index();
            $table->dateTime('scheduled_at')->index();
            $table->string('status', 16)->default('scheduled')->index();
            $table->text('notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('channel', 16)->default('whatsapp')->index();
            $table->string('purpose', 32)->default('follow_up')->index();
            $table->string('firm', 32)->nullable()->index();
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('crm_calls_meetings');
        Schema::dropIfExists('crm_tasks');
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('source'));
    }
};
