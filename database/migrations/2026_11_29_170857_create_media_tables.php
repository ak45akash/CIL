<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique(); // public identifier (URLs, CSV mapping); never the storage path
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('kind', 16)->index(); // image | video | pdf | document
            $table->boolean('is_public')->default(false)->index();

            // Authoritative original, stored byte-for-byte.
            $table->string('disk', 32);
            $table->string('path')->unique(); // private; never exposed
            $table->string('original_filename');
            $table->string('mime_type', 127)->index();
            $table->string('extension', 16);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64)->index();

            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->decimal('duration_seconds', 10, 3)->nullable();

            $table->string('title');
            $table->string('alt_text', 500)->nullable();
            $table->text('caption')->nullable();
            $table->text('description')->nullable();

            $table->string('processing_status', 16)->default('pending')->index(); // pending|processing|ready|failed|not_required
            $table->text('processing_error')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kind', 'created_at']);
        });

        // Generated web copies (responsive sizes, posters). Originals are never overwritten.
        Schema::create('media_derivatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_file_id')->constrained('media_files')->cascadeOnDelete();
            $table->string('variant', 32); // e.g. w640, poster
            $table->string('disk', 32);
            $table->string('path')->unique();
            $table->string('mime_type', 127);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->timestamps();

            $table->unique(['media_file_id', 'variant']);
        });

        // Previous originals kept when a file is replaced.
        Schema::create('media_file_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_file_id')->constrained('media_files')->cascadeOnDelete();
            $table->string('disk', 32);
            $table->string('path')->unique();
            $table->string('original_filename');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->foreignId('replaced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replaced_at');
            $table->timestamps();
        });

        // Where each file is used, so replacement/deletion can warn or be blocked.
        Schema::create('media_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_file_id')->constrained('media_files')->restrictOnDelete();
            $table->morphs('usable');
            $table->string('field', 64);
            $table->timestamps();

            $table->unique(['media_file_id', 'usable_type', 'usable_id', 'field'], 'media_usages_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_usages');
        Schema::dropIfExists('media_file_versions');
        Schema::dropIfExists('media_derivatives');
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('media_folders');
    }
};
