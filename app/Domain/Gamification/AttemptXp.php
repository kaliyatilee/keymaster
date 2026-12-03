<?php

namespace App\Domain\Gamification;

use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;

/**
 * XP for the attempt itself: practice and tests, first lesson passes and
 * lesson repeats. Challenge XP is paid by the ChallengeRecorder.
 */
class AttemptXp
{
    /** Short tries do not earn practice XP. */
    public const MIN_PRACTICE_MS = 15_000;

    public const MIN_PRACTICE_CHARS = 50;

    public function __construct(private readonly XpLedger $xp) {}

    public function award(User $user, TypingAttemptRecorded $event, RewardSummary $summary): void
    {
        $attempt = $event->attempt;
        $result = $event->result;

        if (! $result->completed) {
            return;
        }

        if (in_array($attempt->context_type, ['practice', 'test'], true)) {
            if ($result->elapsedMs >= self::MIN_PRACTICE_MS && $result->charsTyped >= self::MIN_PRACTICE_CHARS) {
                $this->xp->award($user, 'practice_completed', "attempt:{$attempt->id}", 'Practice completed', sourceType: 'typing_attempt', sourceId: $attempt->id, summary: $summary);
            }

            return;
        }

        if ($attempt->context_type !== 'lesson' || $attempt->context_id === null) {
            return;
        }

        $lesson = Lesson::withTrashed()->find($attempt->context_id);
        $progress = LessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $attempt->context_id)
            ->first();

        if ($lesson === null || $progress === null || ! $progress->isPassed()) {
            return;
        }

        $firstPass = $this->xp->award(
            $user,
            'lesson_first_pass',
            "lesson:{$lesson->id}:user:{$user->id}:first_pass",
            'Lesson passed: '.$lesson->title,
            amount: $lesson->xp_reward,
            sourceType: 'lesson',
            sourceId: $lesson->id,
            summary: $summary,
        );

        if ($firstPass === 0) {
            $this->xp->award($user, 'lesson_replay', "attempt:{$attempt->id}", 'Lesson practice', sourceType: 'typing_attempt', sourceId: $attempt->id, summary: $summary);
        }
    }
}
