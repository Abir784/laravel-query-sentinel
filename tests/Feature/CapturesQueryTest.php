<?php

namespace Tests\Feature;

use Abirhossain\LaravelQuerySentinel\Models\QueryAggregate;
use Abirhossain\LaravelQuerySentinel\Models\QueryAlertState;
use Abirhossain\LaravelQuerySentinel\Models\QueryEvent;
use Abirhossain\LaravelQuerySentinel\Models\QueryFingerprint;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CapturesQueryTest extends TestCase
{
    public function test_it_captures_query_events_and_aggregates(): void
    {
        config()->set('query-sentinel.alerts.enabled', true);
        config()->set('query-sentinel.alerts.channels', ['log']);
        config()->set('query-sentinel.alerts.minimum_samples', 1);
        config()->set('query-sentinel.slow_query_ms', 0);

        DB::statement('create table users (id integer primary key, name varchar(255))');
        DB::insert('insert into users (name) values (?)', ['A']);
        DB::select('select * from users where id = ?', [1]);

        $this->assertGreaterThan(0, QueryFingerprint::query()->count());
        $this->assertGreaterThan(0, QueryEvent::query()->count());
        $this->assertGreaterThan(0, QueryAggregate::query()->count());
        $this->assertGreaterThan(0, QueryAlertState::query()->count());
    }
}
