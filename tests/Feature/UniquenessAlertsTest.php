<?php

namespace Tests\Feature;

use Abirhossain\LaravelQueryWatchdog\Models\QueryAlertState;
use Abirhossain\LaravelQueryWatchdog\Models\QueryEvent;
use Abirhossain\LaravelQueryWatchdog\Models\QueryFingerprint;
use Abirhossain\LaravelQueryWatchdog\Services\AlertEngine;
use Tests\TestCase;

class UniquenessAlertsTest extends TestCase
{
    public function test_it_detects_version_regression_alerts(): void
    {
        config()->set('query-watchdog.alerts.enabled', true);
        config()->set('query-watchdog.alerts.channels', ['log']);
        config()->set('query-watchdog.alerts.minimum_samples', 3);
        config()->set('query-watchdog.alerts.minimum_regression_ms', 1);
        config()->set('query-watchdog.alerts.regression_multiplier', 1.5);
        config()->set('query-watchdog.alerts.n_plus_one.enabled', false);

        $fingerprint = QueryFingerprint::query()->create([
            'fingerprint_hash' => hash('sha256', 'fp-regression'),
            'canonical_sql' => 'select * from users where id = ?',
            'operation_type' => 'select',
            'table_candidates' => ['users'],
            'where_columns' => ['id'],
            'join_columns' => [],
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        for ($i = 0; $i < 6; $i++) {
            QueryEvent::query()->create([
                'fingerprint_id' => $fingerprint->id,
                'sql_normalized' => 'select * from users where id = ?',
                'sql_raw_truncated' => 'select * from users where id = '.$i,
                'duration_ms' => 12,
                'connection_name' => 'testing',
                'database_name' => 'testing',
                'route_name' => 'users.show',
                'controller_action' => null,
                'job_class' => null,
                'command_name' => null,
                'request_id' => 'r-base-'.$i,
                'trace_id' => null,
                'environment' => 'testing',
                'app_version' => '1.0.0',
                'occurred_at' => now()->subMinutes(10),
                'created_at' => now()->subMinutes(10),
            ]);
        }

        $latest = null;

        for ($i = 0; $i < 6; $i++) {
            $latest = QueryEvent::query()->create([
                'fingerprint_id' => $fingerprint->id,
                'sql_normalized' => 'select * from users where id = ?',
                'sql_raw_truncated' => 'select * from users where id = '.$i,
                'duration_ms' => 120,
                'connection_name' => 'testing',
                'database_name' => 'testing',
                'route_name' => 'users.show',
                'controller_action' => null,
                'job_class' => null,
                'command_name' => null,
                'request_id' => 'r-cur-'.$i,
                'trace_id' => null,
                'environment' => 'testing',
                'app_version' => '2.0.0',
                'occurred_at' => now(),
                'created_at' => now(),
            ]);
        }

        app(AlertEngine::class)->evaluate($latest);

        $this->assertDatabaseHas('query_watchdog_alert_states', [
            'fingerprint_id' => $fingerprint->id,
            'alert_type' => 'version_regression',
        ]);
    }

    public function test_it_detects_n_plus_one_alerts(): void
    {
        config()->set('query-watchdog.alerts.enabled', true);
        config()->set('query-watchdog.alerts.channels', ['log']);
        config()->set('query-watchdog.alerts.minimum_samples', 999);
        config()->set('query-watchdog.alerts.n_plus_one.enabled', true);
        config()->set('query-watchdog.alerts.n_plus_one.min_repetitions', 3);

        $fingerprint = QueryFingerprint::query()->create([
            'fingerprint_hash' => hash('sha256', 'fp-nplusone'),
            'canonical_sql' => 'select * from comments where post_id = ?',
            'operation_type' => 'select',
            'table_candidates' => ['comments'],
            'where_columns' => ['post_id'],
            'join_columns' => [],
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        $lastEvent = null;
        for ($i = 0; $i < 3; $i++) {
            $lastEvent = QueryEvent::query()->create([
                'fingerprint_id' => $fingerprint->id,
                'sql_normalized' => 'select * from comments where post_id = ?',
                'sql_raw_truncated' => 'select * from comments where post_id = '.$i,
                'duration_ms' => 9,
                'connection_name' => 'testing',
                'database_name' => 'testing',
                'route_name' => 'posts.index',
                'controller_action' => null,
                'job_class' => null,
                'command_name' => null,
                'request_id' => 'request-1',
                'trace_id' => null,
                'environment' => 'testing',
                'app_version' => '2.0.0',
                'occurred_at' => now(),
                'created_at' => now(),
            ]);
        }

        app(AlertEngine::class)->evaluate($lastEvent);

        $this->assertDatabaseHas('query_watchdog_alert_states', [
            'fingerprint_id' => $fingerprint->id,
            'alert_type' => 'n_plus_one',
        ]);

        $this->assertGreaterThan(0, QueryAlertState::query()->count());
    }
}
