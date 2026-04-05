<?php

namespace Abirhossain\LaravelQueryWatchdog\Support;

class PercentileCalculator
{
    /**
     * @param array<int, float> $values
     */
    public function percentile(array $values, float $percentile): float
    {
        if ($values === []) {
            return 0.0;
        }

        sort($values);

        $n = count($values);
        if ($n === 1) {
            return (float) $values[0];
        }

        $rank = ($percentile / 100) * ($n - 1);
        $lower = (int) floor($rank);
        $upper = (int) ceil($rank);

        if ($lower === $upper) {
            return (float) $values[$lower];
        }

        $weight = $rank - $lower;

        return (float) ($values[$lower] + $weight * ($values[$upper] - $values[$lower]));
    }
}
