<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('query_watchdog_aggregates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fingerprint_id')->constrained('query_watchdog_fingerprints')->cascadeOnDelete();
            $table->timestamp('bucket_start_at');
            $table->unsignedInteger('count_total')->default(0);
            $table->unsignedInteger('count_slow')->default(0);
            $table->double('p50_ms')->default(0);
            $table->double('p95_ms')->default(0);
            $table->double('p99_ms')->default(0);
            $table->double('avg_ms')->default(0);
            $table->double('max_ms')->default(0);
            $table->timestamps();

            $table->unique(['fingerprint_id', 'bucket_start_at'], 'qs_agg_fp_bucket_unique');
            $table->index(['bucket_start_at'], 'qs_agg_bucket_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('query_watchdog_aggregates');
    }
};
