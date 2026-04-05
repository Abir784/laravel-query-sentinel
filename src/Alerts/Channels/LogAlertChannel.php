<?php

namespace Abirhossain\LaravelQueryWatchdog\Alerts\Channels;

use Abirhossain\LaravelQueryWatchdog\Alerts\AlertChannel;
use Illuminate\Support\Facades\Log;

class LogAlertChannel implements AlertChannel
{
    public function send(array $payload): void
    {
        Log::warning('query-watchdog alert', $payload);
    }
}
