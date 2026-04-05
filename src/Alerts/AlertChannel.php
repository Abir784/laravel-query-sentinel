<?php

namespace Abirhossain\LaravelQuerySentinel\Alerts;

interface AlertChannel
{
    /**
     * @param array<string, mixed> $payload
     */
    public function send(array $payload): void;
}
