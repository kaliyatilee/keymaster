<?php

namespace App\Domain\Typing\Listeners;

use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Support\Facades\DB;

/**
 * Records progress on a lesson. A lesson is passed by a completed, valid
 * attempt that meets its passing accuracy and (when set) its target WPM.
 */
class UpdateLessonProgress
{
    public function handle(TypingAttemptRecorded $event): void
    {
        $attempt = $event->attempt;

        if ($attempt->context_type !== 'lesson' || $attempt->context_id === null || ! $event->counts()) {
            return;
        }

        $lesson = Lesson::withTrashed()->find($attempt->context_id);

        if ($lesson === null) {
            return;
        }

        $result = $event->result;

        $progress = LessonProgress::query()
            ->where('user_id', $attempt->user_id)
            ->where('lesson_id', $lesson->id)
            ->lockForUpdate()
            ->first() ?? new LessonProgress;

        $wasPassed = $progress->exists && $progress->isPassed();

        $passes = $result->completed
            && ($result->accuracy ?? 0.0) >= $lesson->passingAccuracy()
            && ($lesson->target_wpm === 0 || $result->netWpm >= $lesson->target_wpm);

        $bestWpm = max((float) ($progress->best_net_wpm ?? 0), $result->netWpm);
        $bestAccuracy = max((float) ($progress->best_accuracy ?? 0), $result->accuracy ?? 0.0);

        $progress->forceFill([
            'user_id' => $attempt->user_id,
            'lesson_id' => $lesson->id,
            'status' => $wasPassed || $passes ? 'passed' : 'in_progress',
            'best_net_wpm' => $bestWpm,
            'best_accuracy' => $bestAccuracy,
            'attempts_count' => ($progress->attempts_count ?? 0) + 1,
            'first_passed_at' => $wasPassed ? $progress->first_passed_at : ($passes ? now() : null),
            'last_attempt_at' => now(),
        ])->save();

        if ($passes && ! $wasPassed) {
            DB::table('user_statistics')
                ->where('user_id', $attempt->user_id)
                ->update(['lessons_completed' => DB::raw('lessons_completed + 1'), 'updated_at' => now()]);
        }
    }
}
