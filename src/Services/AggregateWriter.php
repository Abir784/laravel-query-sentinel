<?php

namespace Abirhossain\LaravelQueryWatchdog\Services;

use Abirhossain\LaravelQueryWatchdog\Models\QueryAggregate;
use Abirhossain\LaravelQueryWatchdog\Models\QueryEvent;
use Abirhossain\LaravelQueryWatchdog\Support\PercentileCalculator;
use Carbon\CarbonImmutable;

class AggregateWriter
{
    public function __construct(private readonly PercentileCalculator $percentiles)
    {
    }

    public function updateFor(int $fingerprintId, CarbonImmutable $bucketStart, int $slowMs): void
    {
        $end = $bucketStart->addMinute();

        $durations = QueryEvent::query()
            ->where('fingerprint_id', $fingerprintId)
            ->where('occurred_at', '>=', $bucketStart)
            ->where('occurred_at', '<', $end)
            ->pluck('duration_ms')
            ->map(static fn ($value): float => (float) $value)
            ->all();

        $countTotal = count($durations);
        if ($countTotal === 0) {
            return;
        }

        $countSlow = count(array_filter($durations, static fn (float $ms): bool => $ms >= $slowMs));

        QueryAggregate::query()->updateOrCreate(
            [
                'fingerprint_id' => $fingerprintId,
                'bucket_start_at' => $bucketStart,
            ],
            [
                'count_total' => $countTotal,
                'count_slow' => $countSlow,
                'p50_ms' => $this->percentiles->percentile($durations, 50),
                'p95_ms' => $this->percentiles->percentile($durations, 95),
                'p99_ms' => $this->percentiles->percentile($durations, 99),
                'avg_ms' => (float) array_sum($durations) / $countTotal,
                'max_ms' => max($durations),
            ]
        );
    }
}
