<?php

namespace Abirhossain\LaravelQuerySentinel\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QueryAlertState extends Model
{
    use HasFactory;

    protected $table = 'query_sentinel_alert_states';

    protected $fillable = [
        'fingerprint_id',
        'alert_type',
        'last_alert_at',
        'cooldown_until',
        'last_value',
        'last_baseline_value',
        'last_app_version',
        'metadata',
    ];

    protected $casts = [
        'last_alert_at' => 'datetime',
        'cooldown_until' => 'datetime',
        'last_value' => 'float',
        'last_baseline_value' => 'float',
        'metadata' => 'array',
    ];
}
