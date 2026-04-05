<?php

namespace Abirhossain\LaravelQueryWatchdog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QueryFingerprint extends Model
{
    use HasFactory;

    protected $table = 'query_watchdog_fingerprints';

    protected $fillable = [
        'fingerprint_hash',
        'canonical_sql',
        'operation_type',
        'table_candidates',
        'where_columns',
        'join_columns',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'table_candidates' => 'array',
        'where_columns' => 'array',
        'join_columns' => 'array',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(QueryEvent::class, 'fingerprint_id');
    }
}
