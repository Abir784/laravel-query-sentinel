<?php

namespace Abirhossain\LaravelQuerySentinel\Listeners;

use Abirhossain\LaravelQuerySentinel\Models\QueryEvent;
use Abirhossain\LaravelQuerySentinel\Models\QueryFingerprint;
use Abirhossain\LaravelQuerySentinel\Services\AggregateWriter;
use Abirhossain\LaravelQuerySentinel\Services\AlertEngine;
use Abirhossain\LaravelQuerySentinel\Support\ContextResolver;
use Abirhossain\LaravelQuerySentinel\Support\FingerprintGenerator;
use Abirhossain\LaravelQuerySentinel\Support\SqlNormalizer;
use Carbon\CarbonImmutable;
use Throwable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class CaptureQueryExecuted
{
    public function __construct(
        private readonly SqlNormalizer $normalizer,
        private readonly FingerprintGenerator $fingerprintGenerator,
        private readonly ContextResolver $contextResolver,
        private readonly AggregateWriter $aggregateWriter,
        private readonly AlertEngine $alertEngine,
    ) {
    }

    public function handle(QueryExecuted $event): void
    {
        try {
            if (! $this->schemaReady()) {
                return;
            }

            if (! $this->shouldCapture($event)) {
                return;
            }

            $normalizedSql = $this->normalizer->normalize($event->sql);
            $fingerprintHash = $this->fingerprintGenerator->make($normalizedSql, $event->connectionName);

            $fingerprint = QueryFingerprint::query()->firstOrCreate(
                ['fingerprint_hash' => $fingerprintHash],
                [
                    'canonical_sql' => $normalizedSql,
                    'operation_type' => $this->detectOperation($normalizedSql),
                    'table_candidates' => $this->extractTableCandidates($normalizedSql),
                    'where_columns' => [],
                    'join_columns' => [],
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                ]
            );

            $fingerprint->forceFill([
                'last_seen_at' => now(),
            ])->save();

            $context = $this->contextResolver->current();

            $recordedEvent = QueryEvent::query()->create([
                'fingerprint_id' => $fingerprint->id,
                'sql_normalized' => $normalizedSql,
                'sql_raw_truncated' => Str::limit($event->sql, 2000, ''),
                'duration_ms' => (float) $event->time,
                'connection_name' => $event->connectionName,
                'database_name' => $event->connection->getDatabaseName(),
                'route_name' => Arr::get($context, 'route_name'),
                'controller_action' => Arr::get($context, 'controller_action'),
                'job_class' => Arr::get($context, 'job_class'),
                'command_name' => Arr::get($context, 'command_name'),
                'request_id' => (string) request()?->headers->get('X-Request-Id', ''),
                'trace_id' => null,
                'environment' => (string) Arr::get($context, 'environment', app()->environment()),
                'app_version' => Arr::get($context, 'app_version'),
                'occurred_at' => now(),
                'created_at' => now(),
            ]);

            $bucketStart = CarbonImmutable::now()->second(0);
            $this->aggregateWriter->updateFor(
                $fingerprint->id,
                $bucketStart,
                (int) config('query-sentinel.slow_query_ms', 200)
            );

            $this->alertEngine->evaluate($recordedEvent);
        } catch (Throwable) {
            // Fail-open to avoid breaking application requests due to monitor internals.
            return;
        }
    }

    private function schemaReady(): bool
    {
        static $checking = false;

        if ($checking) {
            return false;
        }

        $checking = true;

        $ready = Schema::hasTable('query_sentinel_fingerprints')
            && Schema::hasTable('query_sentinel_events')
            && Schema::hasTable('query_sentinel_aggregates');

        $checking = false;

        return $ready;
    }

    private function shouldCapture(QueryExecuted $event): bool
    {
        if (! (bool) config('query-sentinel.enabled', true)) {
            return false;
        }

        $normalized = strtolower($event->sql);
        if (str_contains($normalized, 'query_sentinel_events')
            || str_contains($normalized, 'query_sentinel_fingerprints')
            || str_contains($normalized, 'query_sentinel_aggregates')
            || str_contains($normalized, 'query_sentinel_alert_states')) {
            return false;
        }

        $routeName = (string) request()?->route()?->getName();

        // Never capture queries generated while rendering Query Sentinel itself.
        if ($routeName !== '' && Str::is('query-sentinel*', $routeName)) {
            return false;
        }

        foreach ((array) config('query-sentinel.exclude_route_patterns', []) as $pattern) {
            if ($routeName !== '' && Str::is((string) $pattern, $routeName)) {
                return false;
            }
        }

        if (in_array($event->connectionName, (array) config('query-sentinel.exclude_connections', []), true)) {
            return false;
        }

        $slowMs = (int) config('query-sentinel.slow_query_ms', 200);
        $sampleRate = (float) config('query-sentinel.sample_rate_normal_queries', 0.02);

        if ($event->time >= $slowMs) {
            return true;
        }

        return mt_rand(1, 10000) <= (int) ($sampleRate * 10000);
    }

    private function detectOperation(string $normalizedSql): string
    {
        foreach (['select', 'insert', 'update', 'delete'] as $op) {
            if (str_starts_with($normalizedSql, $op)) {
                return $op;
            }
        }

        return 'other';
    }

    /**
     * @return array<int, string>
     */
    private function extractTableCandidates(string $normalizedSql): array
    {
        preg_match_all('/\bfrom\s+([a-z0-9_\.]+)/', $normalizedSql, $matches);
        $tables = $matches[1] ?? [];

        preg_match_all('/\bjoin\s+([a-z0-9_\.]+)/', $normalizedSql, $joinMatches);

        return array_values(array_unique(array_merge($tables, $joinMatches[1] ?? [])));
    }
}
