<?php

namespace App\Domain\Typing\Listeners;

use App\Domain\Typing\Events\TypingAttemptRecorded;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the cached dashboard totals in user_statistics up to date with a
 * single atomic, parameterised UPDATE (safe under concurrent submissions).
 *
 * Practice time counts every valid attempt. Speed and accuracy averages
 * only use completed attempts, so a quick abandoned try does not drag them
 * down or inflate them.
 */
class UpdateUserStatistics
{
    public function handle(TypingAttemptRecorded $event): void
    {
        if (! $event->counts()) {
            return;
        }

        $result = $event->result;
        $userId = $event->attempt->user_id;

        if (! $result->completed) {
            DB::update(
                'UPDATE user_statistics SET total_practice_ms = total_practice_ms + ?, updated_at = ? WHERE user_id = ?',
                [$result->elapsedMs, now(), $userId],
            );

            return;
        }

        DB::update(
            'UPDATE user_statistics SET
                total_practice_ms = total_practice_ms + ?,
                attempts_count = attempts_count + 1,
                sum_net_wpm = sum_net_wpm + ?,
                sum_accuracy = sum_accuracy + ?,
                best_net_wpm = GREATEST(best_net_wpm, ?),
                updated_at = ?
             WHERE user_id = ?',
            [
                $result->elapsedMs,
                $result->netWpm,
                $result->accuracy ?? 0.0,
                $result->netWpm,
                now(),
                $userId,
            ],
        );
    }
}
