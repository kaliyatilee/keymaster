<?php

namespace App\Domain\Classrooms\Listeners;

use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Competition;
use App\Models\CompetitionParticipant;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Keeps each student's best assignment submission and competition result.
 * Runs inside the submission transaction, before gamification.
 *
 * Assignment: every counted attempt is tallied. The best attempt is the
 * fastest one meeting the minimum accuracy (or, if none does yet, the most
 * accurate). The target is met by a completed attempt reaching both the
 * target WPM and the minimum accuracy; after the due date that is "late".
 *
 * Competition: a completed, counted attempt at or above the minimum
 * accuracy scores; ties go to accuracy, then whoever got there first.
 */
class RecordClassroomResult
{
    public function handle(TypingAttemptRecorded $event): void
    {
        match ($event->attempt->context_type) {
            'assignment' => $this->assignment($event),
            'competition' => $this->competition($event),
            default => null,
        };
    }

    private function assignment(TypingAttemptRecorded $event, bool $retry = true): void
    {
        $attempt = $event->attempt;
        $assignment = Assignment::query()->find($attempt->context_id);

        if ($assignment === null || ! $event->counts()) {
            return;
        }

        $submission = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('user_id', $attempt->user_id)
            ->lockForUpdate()
            ->first();

        if ($submission === null) {
            $submission = new AssignmentSubmission;
            $submission->forceFill([
                'assignment_id' => $assignment->id,
                'user_id' => $attempt->user_id,
                'first_submitted_at' => $attempt->ended_at,
            ]);
        }

        $accuracy = (float) ($event->result->accuracy ?? 0.0);
        $wpm = $event->result->netWpm;
        $qualifies = $accuracy >= $assignment->minAccuracy();
        $bestQualifies = $submission->best_accuracy !== null && (float) $submission->best_accuracy >= $assignment->minAccuracy();

        $better = $submission->best_typing_attempt_id === null
            || ($qualifies && ! $bestQualifies)
            || ($qualifies === $bestQualifies && $qualifies && $wpm > (float) $submission->best_net_wpm)
            || ($qualifies === $bestQualifies && ! $qualifies && $accuracy > (float) $submission->best_accuracy);

        if ($better) {
            $submission->forceFill([
                'best_typing_attempt_id' => $attempt->id,
                'best_net_wpm' => $wpm,
                'best_accuracy' => $accuracy,
            ]);
        }

        $metTarget = $event->result->completed && $qualifies && $wpm >= $assignment->target_wpm;

        if ($metTarget && $submission->met_target_at === null) {
            $submission->forceFill([
                'met_target_at' => $attempt->ended_at,
                'status' => $attempt->ended_at->gt($assignment->due_at) ? 'late' : 'met_target',
            ]);
        }

        $submission->forceFill([
            'attempts_count' => $submission->attempts_count + 1,
            'last_submitted_at' => $attempt->ended_at,
        ]);

        try {
            $submission->save();
        } catch (UniqueConstraintViolationException $e) {
            if (! $retry) {
                throw $e;
            }

            $this->assignment($event, false);
        }
    }

    private function competition(TypingAttemptRecorded $event, bool $retry = true): void
    {
        $attempt = $event->attempt;
        $competition = Competition::query()->find($attempt->context_id);

        if ($competition === null || $competition->status !== 'scheduled' || ! $event->counts()) {
            return;
        }

        $participant = CompetitionParticipant::query()
            ->where('competition_id', $competition->id)
            ->where('user_id', $attempt->user_id)
            ->lockForUpdate()
            ->first();

        if ($participant === null) {
            $participant = new CompetitionParticipant;
            $participant->forceFill(['competition_id' => $competition->id, 'user_id' => $attempt->user_id]);
        }

        $accuracy = $event->result->accuracy;
        $score = $event->result->netWpm;
        $scores = $event->result->completed && $accuracy !== null && $accuracy >= $competition->minAccuracy();

        if ($scores) {
            $better = $participant->score === null
                || $score > (float) $participant->score
                || ($score === (float) $participant->score && $accuracy > (float) $participant->accuracy);

            if ($better) {
                $participant->forceFill([
                    'best_typing_attempt_id' => $attempt->id,
                    'score' => $score,
                    'accuracy' => $accuracy,
                    'achieved_at' => $attempt->ended_at,
                ]);
            }
        }

        $participant->forceFill(['attempts_count' => $participant->attempts_count + 1]);

        try {
            $participant->save();
        } catch (UniqueConstraintViolationException $e) {
            if (! $retry) {
                throw $e;
            }

            $this->competition($event, false);
        }
    }
}
