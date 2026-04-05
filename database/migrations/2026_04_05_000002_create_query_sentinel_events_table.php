<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('query_sentinel_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fingerprint_id')->constrained('query_sentinel_fingerprints')->cascadeOnDelete();
            $table->longText('sql_normalized');
            $table->text('sql_raw_truncated')->nullable();
            $table->double('duration_ms');
            $table->string('connection_name', 120);
            $table->string('database_name', 120)->nullable();
            $table->string('route_name')->nullable();
            $table->string('controller_action')->nullable();
            $table->string('job_class')->nullable();
            $table->string('command_name')->nullable();
            $table->string('request_id', 120)->nullable();
            $table->string('trace_id', 120)->nullable();
            $table->string('environment', 50)->nullable();
            $table->string('app_version', 100)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['fingerprint_id', 'occurred_at'], 'qs_events_fp_occurred_idx');
            $table->index(['occurred_at'], 'qs_events_occurred_idx');
            $table->index(['duration_ms'], 'qs_events_duration_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('query_sentinel_events');
    }
};
