<?php

namespace App\Domain\Leaderboards;

use Carbon\CarbonInterface;

/**
 * Leaderboard periods follow UTC so everyone shares the same "today".
 */
final class PeriodKey
{
    public static function for(string $period, CarbonInterface $at): string
    {
        $utc = $at->copy()->utc();

        return match ($period) {
            'daily' => $utc->format('Y-m-d'),
            'weekly' => $utc->format('o-\WW'),
            'monthly' => $utc->format('Y-m'),
            default => 'all',
        };
    }

    public static function current(string $period): string
    {
        return self::for($period, now());
    }
}
