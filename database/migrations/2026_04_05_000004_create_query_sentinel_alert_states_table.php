<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('query_sentinel_alert_states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fingerprint_id')->constrained('query_sentinel_fingerprints')->cascadeOnDelete();
            $table->string('alert_type', 60);
            $table->timestamp('last_alert_at')->nullable();
            $table->timestamp('cooldown_until')->nullable();
            $table->double('last_value')->nullable();
            $table->double('last_baseline_value')->nullable();
            $table->string('last_app_version', 120)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['fingerprint_id', 'alert_type'], 'qs_alert_state_unique');
            $table->index(['cooldown_until'], 'qs_alert_cooldown_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('query_sentinel_alert_states');
    }
};
