<?php

namespace Abirhossain\LaravelQueryWatchdog\Console;

use Abirhossain\LaravelQueryWatchdog\Models\QueryAggregate;
use Abirhossain\LaravelQueryWatchdog\Models\QueryAlertState;
use Abirhossain\LaravelQueryWatchdog\Models\QueryEvent;
use Illuminate\Console\Command;

class PruneQueryWatchdogDataCommand extends Command
{
    protected $signature = 'query-watchdog:prune';

    protected $description = 'Prune old query watchdog raw events and aggregate records.';

    public function handle(): int
    {
        $rawRetention = (int) config('query-watchdog.raw_event_retention_days', 14);
        $aggregateRetention = (int) config('query-watchdog.aggregate_retention_days', 90);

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
