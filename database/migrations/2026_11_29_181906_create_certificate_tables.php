<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which details a certificate records, and which of them the public may see.
        Schema::create('certificate_fields', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('label', 120);
            $table->string('type', 16)->default('text'); // text | number | textarea
            $table->string('unit', 20)->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->char('code', 10)->unique();           // YYYYMMDDNN
            $table->date('issue_date')->index();
            $table->unsignedTinyInteger('sequence');       // NN
            $table->string('reference', 100)->nullable()->unique(); // CIL's own job/reference number (optional)
            $table->string('status', 16)->default('draft')->index(); // draft | published | archived
            $table->timestamp('published_at')->nullable();
            $table->json('details')->nullable();           // field key => value
            $table->foreignId('report_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->foreignId('image_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->boolean('report_public')->default(true); // may visitors open the report file?
            $table->text('internal_notes')->nullable();
            $table->foreignId('import_run_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Old codes that must keep resolving (e.g. printed QR cards) after a code changes.
        Schema::create('certificate_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('alias', 64)->unique();
            $table->foreignId('certificate_id')->constrained()->cascadeOnDelete();
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // Last sequence number issued per day; rows are locked while a code is generated.
        Schema::create('certificate_daily_sequences', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedTinyInteger('last_number')->default(0);
            $table->timestamps();
        });

        // Audit trail of CSV imports (certificates now, videography later).
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32)->index();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mode', 16)->default('create'); // create | update
            $table->string('status', 16)->default('previewed'); // previewed | completed | failed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->json('row_results')->nullable(); // per-row outcome and messages
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
        Schema::dropIfExists('certificate_daily_sequences');
        Schema::dropIfExists('certificate_aliases');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('certificate_fields');
    }
};
