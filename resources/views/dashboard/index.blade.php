<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Query Sentinel</title>
    <style>
        :root {
            --bg: #f7f9f2;
            --ink: #1b1f1d;
            --panel: #ffffff;
            --accent: #22543d;
            --warn: #b45309;
            --muted: #5b645f;
            --line: #d9e1db;
        }
        body {
            margin: 0;
            font-family: "IBM Plex Sans", "Segoe UI", sans-serif;
            background: radial-gradient(circle at top right, #dcefe5 0%, var(--bg) 50%, #ecf2df 100%);
            color: var(--ink);
        }
        .wrap {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .panel {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 1rem;
            box-shadow: 0 8px 30px rgba(22, 36, 28, 0.08);
            margin-bottom: 1rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        th, td {
            text-align: left;
            padding: 0.6rem;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }
        .pill {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            border-radius: 999px;
            font-size: 0.75rem;
            background: #e7f3ec;
            color: var(--accent);
        }
        .warn {
            color: var(--warn);
            font-weight: 600;
        }
        code {
            background: #eef4ef;
            padding: 0.1rem 0.3rem;
            border-radius: 4px;
        }
        a { color: var(--accent); }
        .meta { color: var(--muted); font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="panel">
        <h1>Query Sentinel</h1>
        <p class="meta">Slow threshold: <strong>{{ $slowThreshold }}ms</strong> | Last 24h high-p95 fingerprints</p>
    </div>

    <div class="panel">
        <h2>Recent Fingerprints</h2>
        <table>
            <thead>
            <tr>
                <th>Hash</th>
                <th>Last Seen</th>
                <th>Latest Duration</th>
                <th>Route / Command</th>
            </tr>
            </thead>
            <tbody>
            @forelse($recentEvents as $fp)
                @php($latest = $fp->events->first())
                <tr>
                    <td><a href="{{ route('query-sentinel.fingerprints.show', $fp->id) }}">{{ substr($fp->fingerprint_hash, 0, 16) }}</a></td>
                    <td>{{ optional($fp->last_seen_at)->diffForHumans() }}</td>
                    <td>{{ $latest ? number_format((float) $latest->duration_ms, 2).'ms' : '-' }}</td>
                    <td>{{ $latest?->route_name ?? $latest?->command_name ?? 'n/a' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">No fingerprints recorded yet.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h2>Top Fingerprints</h2>
        <table>
            <thead>
            <tr>
                <th>Fingerprint</th>
                <th>Operation</th>
                <th>Count</th>
                <th>Max p95 (ms)</th>
                <th>Max duration (ms)</th>
            </tr>
            </thead>
            <tbody>
            @forelse($topFingerprints as $row)
                <tr>
                    <td>
                        <a href="{{ route('query-sentinel.fingerprints.show', $row->fingerprint_id) }}">
                            {{ substr(optional($row->fingerprint)->fingerprint_hash, 0, 16) }}
                        </a>
                        <div><code>{{ \Illuminate\Support\Str::limit(optional($row->fingerprint)->canonical_sql, 100) }}</code></div>
                    </td>
                    <td><span class="pill">{{ optional($row->fingerprint)->operation_type }}</span></td>
                    <td>{{ (int) $row->total_count }}</td>
                    <td class="{{ $row->max_p95 >= $slowThreshold ? 'warn' : '' }}">{{ number_format((float) $row->max_p95, 2) }}</td>
                    <td>{{ number_format((float) $row->max_ms, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">No query data yet.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
