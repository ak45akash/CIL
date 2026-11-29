<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product detail fields shown beside the video, with a default visibility.
        Schema::create('videography_fields', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('label', 120);
            $table->string('type', 16)->default('text'); // text | number | textarea
            $table->string('unit', 20)->nullable();
            $table->boolean('is_public')->default(true);  // default; each video can hide fields
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('videography_items', function (Blueprint $table) {
            $table->id();
            $table->string('video_code', 32)->unique();          // public code visitors search for
            $table->date('code_date')->nullable()->index();
            $table->unsignedSmallInteger('sequence')->nullable();
            $table->string('video_id', 64)->nullable()->unique(); // CIL's Video ID (distinct from Certification ID)
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 16)->default('draft')->index(); // draft | published | archived
            $table->timestamp('published_at')->nullable();
            $table->json('details')->nullable();       // field key => value
            $table->json('hidden_fields')->nullable(); // field keys hidden on this video only
            $table->foreignId('video_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->foreignId('poster_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->text('terms')->nullable();           // overrides the default disclaimer when set
            $table->text('internal_notes')->nullable();
            $table->foreignId('import_run_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('videography_daily_sequences', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedSmallInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videography_daily_sequences');
        Schema::dropIfExists('videography_items');
        Schema::dropIfExists('videography_fields');
    }
};
