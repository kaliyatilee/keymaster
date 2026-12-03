<?php

namespace App\Domain\Typing\Replay;

/**
 * Mirrors resources/js/features/typing/engine/scoring.ts.
 *
 *   gross WPM = chars typed   / 5 / elapsed minutes
 *   net WPM   = chars correct / 5 / elapsed minutes
 *   accuracy  = chars correct / chars typed * 100
 *
 * Integer arithmetic with half-up rounding to two decimals, so both sides
 * agree exactly.
 */
final class Scoring
{
    public const MIN_SCORABLE_MS = 1000;

    public static function roundDiv(int $a, int $b): int
    {
        return intdiv(2 * $a + $b, 2 * $b);
    }

    public static function wpm(int $chars, int $elapsedMs): float
    {
        if ($elapsedMs < self::MIN_SCORABLE_MS || $chars <= 0) {
            return 0.0;
        }

        return self::roundDiv($chars * 1_200_000, $elapsedMs) / 100;
    }

    public static function accuracy(int $correct, int $typed): ?float
    {
        if ($typed <= 0) {
            return null;
        }

        return self::roundDiv($correct * 10_000, $typed) / 100;
    }
}
