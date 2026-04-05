<?php

namespace Abirhossain\LaravelQuerySentinel\Console;

use Abirhossain\LaravelQuerySentinel\Models\QueryAggregate;
use Abirhossain\LaravelQuerySentinel\Models\QueryAlertState;
use Abirhossain\LaravelQuerySentinel\Models\QueryEvent;
use Illuminate\Console\Command;

class PruneQuerySentinelDataCommand extends Command
{
    protected $signature = 'query-sentinel:prune';

    protected $description = 'Prune old query sentinel raw events and aggregate records.';

    public function handle(): int
    {
        $rawRetention = (int) config('query-sentinel.raw_event_retention_days', 14);
        $aggregateRetention = (int) config('query-sentinel.aggregate_retention_days', 90);

        $rawDeleted = QueryEvent::query()
            ->where('occurred_at', '<', now()->subDays($rawRetention))
            ->delete();

        $aggregateDeleted = QueryAggregate::query()
            ->where('bucket_start_at', '<', now()->subDays($aggregateRetention))
            ->delete();

        $alertStateDeleted = QueryAlertState::query()
            ->where('updated_at', '<', now()->subDays($aggregateRetention))
            ->delete();

        $this->info("Pruned {$rawDeleted} raw events, {$aggregateDeleted} aggregates, and {$alertStateDeleted} alert states.");

        return self::SUCCESS;
    }
}
