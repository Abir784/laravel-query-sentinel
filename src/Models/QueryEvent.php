<?php

namespace Abirhossain\LaravelQueryWatchdog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueryEvent extends Model
{
    use HasFactory;

    protected $table = 'query_watchdog_events';

    public $timestamps = false;

    protected $fillable = [
        'fingerprint_id',
        'sql_normalized',
        'sql_raw_truncated',
        'duration_ms',
        'connection_name',
        'database_name',
        'route_name',
        'controller_action',
        'job_class',
        'command_name',
        'request_id',
        'trace_id',
        'environment',
        'app_version',
        'occurred_at',
        'created_at',
    ];

    protected $casts = [
        'duration_ms' => 'float',
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function fingerprint(): BelongsTo
    {
        return $this->belongsTo(QueryFingerprint::class, 'fingerprint_id');
    }
}
