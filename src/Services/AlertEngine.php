<?php

namespace Abirhossain\LaravelQuerySentinel\Services;

use Abirhossain\LaravelQuerySentinel\Alerts\AlertDispatcher;
use Abirhossain\LaravelQuerySentinel\Models\QueryAggregate;
use Abirhossain\LaravelQuerySentinel\Models\QueryAlertState;
use Abirhossain\LaravelQuerySentinel\Models\QueryEvent;
use Abirhossain\LaravelQuerySentinel\Models\QueryFingerprint;
use Abirhossain\LaravelQuerySentinel\Support\PercentileCalculator;

class AlertEngine
{
    public function __construct(
        private readonly AlertDispatcher $dispatcher,
        private readonly PercentileCalculator $percentiles,
    ) {
    }

    public function evaluate(QueryEvent $event): void
    {
        if (! (bool) config('query-sentinel.alerts.enabled', false)) {
            return;
        }

        $fingerprint = QueryFingerprint::query()->find($event->fingerprint_id);
        if ($fingerprint === null) {
            return;
        }

        $this->evaluateSlowP95($event, $fingerprint);
        $this->evaluateRegressionByVersion($event, $fingerprint);
        $this->evaluateNPlusOne($event, $fingerprint);
    }

    private function evaluateSlowP95(QueryEvent $event, QueryFingerprint $fingerprint): void
    {
        $windowMinutes = (int) config('query-sentinel.alerts.analysis_window_minutes', 60);
        $minSamples = (int) config('query-sentinel.alerts.minimum_samples', 20);
        $slowThreshold = (int) config('query-sentinel.slow_query_ms', 200);

        $latestBuckets = QueryAggregate::query()
            ->where('fingerprint_id', $fingerprint->id)
            ->where('bucket_start_at', '>=', now()->subMinutes($windowMinutes))
            ->get(['p95_ms', 'count_total']);

        if ($latestBuckets->sum('count_total') < $minSamples) {
            return;
        }

        $currentP95 = (float) $latestBuckets->max('p95_ms');
        if ($currentP95 < $slowThreshold) {
            return;
        }

        $this->emitWithCooldown(
            $fingerprint,
            'slow_p95',
            $currentP95,
            null,
            $event,
            ['window_minutes' => $windowMinutes]
        );
    }

    private function evaluateRegressionByVersion(QueryEvent $event, QueryFingerprint $fingerprint): void
    {
        $version = (string) ($event->app_version ?: 'unknown');
        $minimumRegression = (int) config('query-sentinel.alerts.minimum_regression_ms', 150);
        $multiplier = (float) config('query-sentinel.alerts.regression_multiplier', 2.0);
        $historyDays = (int) config('query-sentinel.alerts.regression_history_days', 14);
        $minSamples = (int) config('query-sentinel.alerts.minimum_samples', 20);

        $currentDurations = QueryEvent::query()
            ->where('fingerprint_id', $fingerprint->id)
            ->where('app_version', $version)
            ->where('occurred_at', '>=', now()->subDays($historyDays))
            ->pluck('duration_ms')
            ->map(static fn ($value): float => (float) $value)
            ->all();

        if (count($currentDurations) < $minSamples) {
            return;
        }

        $baselineDurations = QueryEvent::query()
            ->where('fingerprint_id', $fingerprint->id)
            ->where('occurred_at', '>=', now()->subDays($historyDays))
            ->where(function ($query) use ($version): void {
                $query->whereNull('app_version')->orWhere('app_version', '!=', $version);
            })
            ->pluck('duration_ms')
            ->map(static fn ($value): float => (float) $value)
            ->all();

        if (count($baselineDurations) < $minSamples) {
            return;
        }

        $currentP95 = $this->percentiles->percentile($currentDurations, 95);
        $baselineP95 = $this->percentiles->percentile($baselineDurations, 95);

        if ($currentP95 < $minimumRegression || $baselineP95 <= 0.0) {
            return;
        }

        $factor = $currentP95 / $baselineP95;
        if ($factor < $multiplier) {
            return;
        }

        $this->emitWithCooldown(
            $fingerprint,
            'version_regression',
            $currentP95,
            $baselineP95,
            $event,
            ['regression_factor' => round($factor, 3)]
        );
    }

    private function evaluateNPlusOne(QueryEvent $event, QueryFingerprint $fingerprint): void
    {
        if (! (bool) config('query-sentinel.alerts.n_plus_one.enabled', true)) {
            return;
        }

        $requestId = (string) ($event->request_id ?? '');
        if ($requestId === '') {
            return;
        }

        $minRepetitions = (int) config('query-sentinel.alerts.n_plus_one.min_repetitions', 12);
        $repetitions = QueryEvent::query()
            ->where('request_id', $requestId)
            ->where('fingerprint_id', $fingerprint->id)
            ->count();

        if ($repetitions < $minRepetitions) {
            return;
        }

        $this->emitWithCooldown(
            $fingerprint,
            'n_plus_one',
            (float) $repetitions,
            null,
            $event,
            ['request_id' => $requestId]
        );
    }

    private function emitWithCooldown(
        QueryFingerprint $fingerprint,
        string $alertType,
        float $currentValue,
        ?float $baselineValue,
        QueryEvent $event,
        array $metadata = []
    ): void {
        $state = QueryAlertState::query()->firstOrNew([
            'fingerprint_id' => $fingerprint->id,
            'alert_type' => $alertType,
        ]);

        if ($state->cooldown_until !== null && $state->cooldown_until->isFuture()) {
            return;
        }

        $cooldownUntil = now()->addMinutes((int) config('query-sentinel.alerts.cooldown_minutes', 30));

        $state->fill([
            'last_alert_at' => now(),
            'cooldown_until' => $cooldownUntil,
            'last_value' => $currentValue,
            'last_baseline_value' => $baselineValue,
            'last_app_version' => $event->app_version,
            'metadata' => $metadata,
        ])->save();

        $this->dispatcher->dispatch([
            'alert_type' => $alertType,
            'fingerprint_hash' => $fingerprint->fingerprint_hash,
            'canonical_sql' => $fingerprint->canonical_sql,
            'current_value' => round($currentValue, 3),
            'baseline_value' => $baselineValue !== null ? round($baselineValue, 3) : null,
            'app_version' => $event->app_version,
            'context' => $event->route_name ?? $event->command_name ?? $event->controller_action,
            'metadata' => $metadata,
        ]);
    }
}
