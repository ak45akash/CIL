<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('priority', 16)->default('medium')->index()->after('state');
        });

        Schema::table('lead_firm_states', function (Blueprint $table) {
            $table->dateTime('converted_at')->nullable()->index()->after('follow_up_reminded_at');
        });

        // Leads already converted: their last update is the closest known time.
        DB::table('lead_firm_states')
            ->where('status', 'converted')
            ->update(['converted_at' => DB::raw('updated_at')]);

        // One timeline per lead: status changes, comments, follow-ups,
        // assignment and priority changes, each with its sub-firm.
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('firm', 32)->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 32)->index();
            $table->string('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
        Schema::table('lead_firm_states', fn (Blueprint $table) => $table->dropColumn('converted_at'));
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('priority'));
    }
};
