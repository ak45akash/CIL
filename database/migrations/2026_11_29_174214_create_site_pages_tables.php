<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fixed website pages (home, about, …) edited by staff. Live content sits in
        // the columns; unpublished edits wait in `draft` until someone publishes them.
        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();      // stable identifier used by routes
            $table->string('title');
            $table->string('hero_eyebrow', 100)->nullable();
            $table->string('hero_title')->nullable();
            $table->text('hero_intro')->nullable();
            $table->foreignId('hero_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->json('sections')->nullable();     // builder blocks
            $table->string('seo_title', 191)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->foreignId('social_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->boolean('noindex')->default(false);
            $table->json('draft')->nullable();
            $table->timestamp('draft_updated_at')->nullable();
            $table->foreignId('draft_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('company')->nullable();
            $table->string('topic', 40);
            $table->text('message');
            $table->string('status', 16)->default('new')->index(); // new | handled | spam
            $table->text('staff_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('ip_hash', 64)->nullable(); // hashed, for abuse checks only
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('site_pages');
    }
};
