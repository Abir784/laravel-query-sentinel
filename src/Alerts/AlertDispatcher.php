<?php

namespace Abirhossain\LaravelQueryWatchdog\Alerts;

use Abirhossain\LaravelQueryWatchdog\Alerts\Channels\LogAlertChannel;
use Abirhossain\LaravelQueryWatchdog\Alerts\Channels\MailAlertChannel;
use Abirhossain\LaravelQueryWatchdog\Alerts\Channels\SlackWebhookAlertChannel;

class AlertDispatcher
{
    /**
     * @var array<string, class-string<AlertChannel>>
     */
    private array $channelMap = [
        'log' => LogAlertChannel::class,
        'mail' => MailAlertChannel::class,
        'slack' => SlackWebhookAlertChannel::class,
    ];

    public function dispatch(array $payload): void
    {
        foreach ((array) config('query-watchdog.alerts.channels', ['log']) as $channelName) {
            $channelName = (string) $channelName;
            if (! isset($this->channelMap[$channelName])) {
                continue;
            }

            $channel = app()->make($this->channelMap[$channelName]);
            $channel->send($payload);
        }
    }
}
