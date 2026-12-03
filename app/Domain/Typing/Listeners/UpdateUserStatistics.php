<?php

namespace App\Domain\Typing\Listeners;

use App\Domain\Typing\Events\TypingAttemptRecorded;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the cached dashboard totals in user_statistics up to date with
 * single atomic UPDATEs (safe under concurrent submissions).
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
        $updates = [
            'total_practice_ms' => DB::raw('total_practice_ms + '.(int) $result->elapsedMs),
            'updated_at' => now(),
        ];

        if ($result->completed) {
            $net = number_format($result->netWpm, 2, '.', '');
            $accuracy = number_format($result->accuracy ?? 0.0, 2, '.', '');

            $updates += [
                'attempts_count' => DB::raw('attempts_count + 1'),
                'sum_net_wpm' => DB::raw("sum_net_wpm + {$net}"),
                'sum_accuracy' => DB::raw("sum_accuracy + {$accuracy}"),
                'best_net_wpm' => DB::raw("GREATEST(best_net_wpm, {$net})"),
            ];
        }

        DB::table('user_statistics')->where('user_id', $event->attempt->user_id)->update($updates);
    }
}
