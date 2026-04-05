<?php

namespace Abirhossain\LaravelQueryWatchdog\Support;

class SqlNormalizer
{
    public function normalize(string $sql): string
    {
        $sql = preg_replace('/\s+/', ' ', trim($sql)) ?? trim($sql);

        // Replace quoted strings and numbers with placeholders for stable grouping.
        $sql = preg_replace('/\'(?:\\\'|[^\'])*\'/', '?', $sql) ?? $sql;
        $sql = preg_replace('/\b\d+\b/', '?', $sql) ?? $sql;

        return strtolower($sql);
    }
}
