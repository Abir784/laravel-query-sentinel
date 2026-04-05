<?php

namespace Abirhossain\LaravelQuerySentinel\Alerts\Channels;

use Abirhossain\LaravelQuerySentinel\Alerts\AlertChannel;
use Illuminate\Support\Facades\Mail;

class MailAlertChannel implements AlertChannel
{
    public function send(array $payload): void
    {
        $to = (string) config('query-sentinel.alerts.mail_to', '');
        if ($to === '') {
            return;
        }

        $subject = sprintf(
            '[Query Sentinel] %s (%s)',
            strtoupper((string) ($payload['alert_type'] ?? 'alert')),
            (string) ($payload['fingerprint_hash'] ?? 'unknown')
        );

        $lines = [
            'Alert Type: '.($payload['alert_type'] ?? 'unknown'),
            'Fingerprint: '.($payload['fingerprint_hash'] ?? 'unknown'),
            'Current Value: '.($payload['current_value'] ?? 'n/a'),
            'Baseline Value: '.($payload['baseline_value'] ?? 'n/a'),
            'App Version: '.($payload['app_version'] ?? 'n/a'),
            'Route/Command: '.($payload['context'] ?? 'n/a'),
            'SQL: '.($payload['canonical_sql'] ?? 'n/a'),
        ];

        Mail::raw(implode(PHP_EOL, $lines), function ($message) use ($to, $subject): void {
            $message->to($to)->subject($subject);
        });
    }
}
