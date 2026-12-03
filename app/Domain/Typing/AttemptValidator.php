<?php

namespace App\Domain\Typing;

use App\Domain\Typing\Replay\ReplayResult;

/**
 * Plausibility checks run after the server has replayed a log.
 *
 *  - Rejected: the log cannot be genuine (longer than the session itself,
 *    or absurdly many events). Nothing is stored as a result.
 *  - Flagged: stored, but earns no XP or leaderboard place until an admin
 *    upholds it (Phase 4/6).
 */
final class AttemptValidator
{
    /** Faster than any recorded human typing sustained over a test. */
    public const MAX_PLAUSIBLE_WPM = 250.0;

    /** Network and clock jitter allowed between browser and server. */
    public const CLOCK_TOLERANCE_MS = 2000;

    /** Below this median gap between keys, typing is almost certainly scripted. */
    public const MIN_MEDIAN_KEY_GAP_MS = 15;

    /** Humans are irregular: near-identical gaps suggest a script. */
    public const MIN_KEY_GAP_STDDEV_MS = 4.0;

    /** Rhythm checks need enough keys to be meaningful. */
    public const RHYTHM_MIN_KEYS = 50;

    /**
     * @param  list<array<int, mixed>>  $events
     */
    public function validate(
        ReplayResult $result,
        array $events,
        int $targetLength,
        int $sessionAgeMs,
    ): AttemptVerdict {
        if (count($events) > $targetLength * 4 + 200) {
            return new AttemptVerdict(AttemptVerdict::REJECTED, ['too_many_events']);
        }

        $lastT = $events === [] ? 0 : (int) ($events[array_key_last($events)][0] ?? 0);

        if ($lastT > $sessionAgeMs + self::CLOCK_TOLERANCE_MS) {
            return new AttemptVerdict(AttemptVerdict::REJECTED, ['log_longer_than_session']);
        }

        $flags = [];

        if ($result->netWpm > self::MAX_PLAUSIBLE_WPM || $result->grossWpm > self::MAX_PLAUSIBLE_WPM * 1.2) {
            $flags[] = 'implausible_speed';
        }

        $gaps = $this->keyGaps($events);

        if (count($gaps) >= self::RHYTHM_MIN_KEYS) {
            if ($this->median($gaps) < self::MIN_MEDIAN_KEY_GAP_MS) {
                $flags[] = 'keys_too_fast';
            }

            if ($this->stddev($gaps) < self::MIN_KEY_GAP_STDDEV_MS) {
                $flags[] = 'robotic_rhythm';
            }
        }

        return new AttemptVerdict($flags === [] ? AttemptVerdict::VALID : AttemptVerdict::FLAGGED, $flags);
    }

    /**
     * @param  list<array<int, mixed>>  $events
     * @return list<int>
     */
    private function keyGaps(array $events): array
    {
        $gaps = [];
        $previous = null;

        foreach ($events as $event) {
            if (($event[1] ?? null) !== 'c') {
                $previous = null; // pauses and corrections break a run

                continue;
            }

            $t = (int) $event[0];

            if ($previous !== null) {
                $gaps[] = $t - $previous;
            }

            $previous = $t;
        }

        return $gaps;
    }

    /**
     * @param  list<int>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        return $count % 2 === 1
            ? (float) $values[$middle]
            : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    /**
     * @param  list<int>  $values
     */
    private function stddev(array $values): float
    {
        $mean = array_sum($values) / count($values);
        $variance = array_sum(array_map(fn (int $v) => ($v - $mean) ** 2, $values)) / count($values);

        return sqrt($variance);
    }
}
