<?php

namespace Abirhossain\LaravelQueryWatchdog\Alerts\Channels;

use Abirhossain\LaravelQueryWatchdog\Alerts\AlertChannel;
use Illuminate\Support\Facades\Http;

class SlackWebhookAlertChannel implements AlertChannel
{
    public function send(array $payload): void
    {
        $webhook = (string) config('query-watchdog.alerts.slack_webhook_url', '');
        if ($webhook === '') {
            return;
        }

        $text = sprintf(
            "*Query Watchdog Alert*\nType: %s\nFingerprint: %s\nCurrent: %s\nBaseline: %s\nVersion: %s\nContext: %s",
            $payload['alert_type'] ?? 'unknown',
            $payload['fingerprint_hash'] ?? 'unknown',
            $payload['current_value'] ?? 'n/a',
            $payload['baseline_value'] ?? 'n/a',
            $payload['app_version'] ?? 'n/a',
            $payload['context'] ?? 'n/a',
        );

        Http::timeout(3)->post($webhook, ['text' => $text]);
    }
}
