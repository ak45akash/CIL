<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Managers without delete rights request deletion instead: the record is
 * unpublished and marked here so an Admin can review, delete it for real,
 * or publish it again. Nothing existing is changed by this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['certificates', 'videography_items'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->timestamp('deletion_requested_at')->nullable()->index();
                $blueprint->unsignedBigInteger('deletion_requested_by')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['certificates', 'videography_items'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn(['deletion_requested_at', 'deletion_requested_by']);
            });
        }
    }
};
