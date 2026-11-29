<?php

use Illuminate\Database\Migrations\Migration;
use Tests\Fixtures\TestArticle;

// Test-only table, created with the rest of the schema so no DDL runs mid-test
// (MySQL DDL implicitly commits and would break RefreshDatabase transactions).
return new class extends Migration
{
    public function up(): void
    {
        TestArticle::createTable();
    }
};
