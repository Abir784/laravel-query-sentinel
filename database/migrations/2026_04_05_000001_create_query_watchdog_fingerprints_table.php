<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('query_watchdog_fingerprints', function (Blueprint $table): void {
            $table->id();
            $table->string('fingerprint_hash', 64)->unique();
            $table->longText('canonical_sql');
            $table->string('operation_type', 20)->default('other');
            $table->json('table_candidates')->nullable();
            $table->json('where_columns')->nullable();
            $table->json('join_columns')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('query_watchdog_fingerprints');
    }
};
