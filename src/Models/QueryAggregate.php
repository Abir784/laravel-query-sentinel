<?php

namespace Abirhossain\LaravelQueryWatchdog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueryAggregate extends Model
{
    use HasFactory;

    protected $table = 'query_watchdog_aggregates';

    protected $fillable = [
        'fingerprint_id',
        'bucket_start_at',
        'count_total',
        'count_slow',
        'p50_ms',
        'p95_ms',
        'p99_ms',
        'avg_ms',
        'max_ms',
    ];

    protected $casts = [
        'bucket_start_at' => 'datetime',
        'count_total' => 'int',
        'count_slow' => 'int',
        'p50_ms' => 'float',
        'p95_ms' => 'float',
        'p99_ms' => 'float',
        'avg_ms' => 'float',
        'max_ms' => 'float',
    ];

    public function fingerprint(): BelongsTo
    {
        return $this->belongsTo(QueryFingerprint::class, 'fingerprint_id');
    }
}
