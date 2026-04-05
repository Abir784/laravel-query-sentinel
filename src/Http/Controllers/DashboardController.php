<?php

namespace Abirhossain\LaravelQuerySentinel\Http\Controllers;

use Abirhossain\LaravelQuerySentinel\Models\QueryAggregate;
use Abirhossain\LaravelQuerySentinel\Models\QueryFingerprint;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        $topFingerprints = QueryAggregate::query()
            ->selectRaw('fingerprint_id, SUM(count_total) as total_count, MAX(p95_ms) as max_p95, MAX(max_ms) as max_ms')
            ->where('bucket_start_at', '>=', now()->subDay())
            ->groupBy('fingerprint_id')
            ->orderByDesc('max_p95')
            ->limit(20)
            ->with('fingerprint:id,canonical_sql,operation_type,fingerprint_hash')
            ->get();

        $recentEvents = QueryFingerprint::query()
            ->with(['events' => function ($query): void {
                $query->latest('occurred_at')->limit(1);
            }])
            ->latest('last_seen_at')
            ->limit(10)
            ->get();

        return view('query-sentinel::dashboard.index', [
            'topFingerprints' => $topFingerprints,
            'recentEvents' => $recentEvents,
            'slowThreshold' => (int) config('query-sentinel.slow_query_ms', 200),
        ]);
    }

    public function show(QueryFingerprint $fingerprint)
    {
        $events = $fingerprint->events()
            ->latest('occurred_at')
            ->limit(100)
            ->get();

        $aggregates = QueryAggregate::query()
            ->where('fingerprint_id', $fingerprint->id)
            ->latest('bucket_start_at')
            ->limit(120)
            ->get();

        return view('query-sentinel::dashboard.show', [
            'fingerprint' => $fingerprint,
            'events' => $events,
            'aggregates' => $aggregates,
        ]);
    }
}
