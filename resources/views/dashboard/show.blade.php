<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fingerprint Detail</title>
    <style>
        :root {
            --bg: #f6f8fb;
            --ink: #101828;
            --panel: #fff;
            --line: #e4e7ec;
            --accent: #1d4ed8;
        }
        body { margin: 0; background: linear-gradient(160deg, #eff4ff 0%, var(--bg) 50%, #f0fdf4 100%); color: var(--ink); font-family: "IBM Plex Sans", "Segoe UI", sans-serif; }
        .wrap { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; }
        .panel { background: var(--panel); border: 1px solid var(--line); border-radius: 14px; padding: 1rem; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.55rem; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; font-size: 0.92rem; }
        code { background: #eef2ff; padding: 0.2rem 0.4rem; border-radius: 4px; display: inline-block; max-width: 100%; word-break: break-word; }
        a { color: var(--accent); }
    </style>
</head>
<body>
<div class="wrap">
    <div class="panel">
        <p><a href="{{ route('query-watchdog.dashboard') }}">Back to dashboard</a></p>
        <h1>Fingerprint {{ substr($fingerprint->fingerprint_hash, 0, 20) }}</h1>
        <p><strong>Operation:</strong> {{ $fingerprint->operation_type }}</p>
        <p><code>{{ $fingerprint->canonical_sql }}</code></p>
    </div>

    <div class="panel">
        <h2>Recent Aggregates</h2>
        <table>
            <thead>
            <tr>
                <th>Bucket</th>
                <th>Count</th>
                <th>Slow</th>
                <th>p50</th>
                <th>p95</th>
                <th>p99</th>
                <th>Avg</th>
                <th>Max</th>
            </tr>
            </thead>
            <tbody>
            @forelse($aggregates as $agg)
                <tr>
                    <td>{{ $agg->bucket_start_at }}</td>
                    <td>{{ $agg->count_total }}</td>
                    <td>{{ $agg->count_slow }}</td>
                    <td>{{ number_format((float) $agg->p50_ms, 2) }}</td>
                    <td>{{ number_format((float) $agg->p95_ms, 2) }}</td>
                    <td>{{ number_format((float) $agg->p99_ms, 2) }}</td>
                    <td>{{ number_format((float) $agg->avg_ms, 2) }}</td>
                    <td>{{ number_format((float) $agg->max_ms, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No aggregate buckets yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h2>Recent Events</h2>
        <table>
            <thead>
            <tr>
                <th>Time</th>
                <th>Duration</th>
                <th>Connection</th>
                <th>Route / Command</th>
                <th>SQL</th>
            </tr>
            </thead>
            <tbody>
            @forelse($events as $event)
                <tr>
                    <td>{{ $event->occurred_at }}</td>
                    <td>{{ number_format((float) $event->duration_ms, 2) }}ms</td>
                    <td>{{ $event->connection_name }}</td>
                    <td>{{ $event->route_name ?? $event->command_name ?? 'n/a' }}</td>
                    <td><code>{{ \Illuminate\Support\Str::limit($event->sql_raw_truncated, 120) }}</code></td>
                </tr>
            @empty
                <tr><td colspan="5">No events yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
