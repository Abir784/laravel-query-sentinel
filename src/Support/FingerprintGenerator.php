<?php

namespace Abirhossain\LaravelQuerySentinel\Support;

class FingerprintGenerator
{
    public function make(string $normalizedSql, string $connectionName): string
    {
        return hash('sha256', $connectionName.'|'.$normalizedSql);
    }
}
