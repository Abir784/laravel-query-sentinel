<?php

namespace Abirhossain\LaravelQuerySentinel\Alerts\Channels;

use Abirhossain\LaravelQuerySentinel\Alerts\AlertChannel;
use Illuminate\Support\Facades\Log;

class LogAlertChannel implements AlertChannel
{
    public function send(array $payload): void
    {
        Log::warning('query-sentinel alert', $payload);
    }
}
