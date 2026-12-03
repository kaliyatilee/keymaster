<?php

namespace App\Domain\Gamification;

use App\Models\TypingAttempt;
use App\Models\User;
use App\Models\UserStreak;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Daily practice and streaks, measured in the learner's own timezone.
 *
 * A day "qualifies" when practice time reaches the learner's daily goal.
 * The first qualifying day after yesterday's extends the streak; a gap
 * resets it to 1. Each day can only qualify once.
 */
class PracticeTracker
{
    /** Streak lengths that earn bonus XP. */
    public const MILESTONES = [3, 7, 14, 30];

    public function __construct(private readonly XpLedger $xp) {}

    public function record(User $user, TypingAttempt $attempt, RewardSummary $summary): void
    {
        $localDate = $attempt->ended_at->setTimezone($user->timezone)->toDateString();

        DB::statement(
            'INSERT INTO practice_days (user_id, local_date, practice_ms, qualified, created_at, updated_at)
             VALUES (?, ?, ?, 0, ?, ?) AS incoming
             ON DUPLICATE KEY UPDATE practice_ms = practice_days.practice_ms + incoming.practice_ms, updated_at = incoming.updated_at',
            [$user->id, $localDate, $attempt->elapsed_ms, now(), now()],
        );

        $day = DB::table('practice_days')
            ->where('user_id', $user->id)
            ->where('local_date', $localDate)
            ->lockForUpdate()
            ->first(['practice_ms', 'qualified']);

        $goalMs = max(1, $user->profile?->daily_goal_minutes ?? 10) * 60_000;

        if ($day === null || (bool) $day->qualified || (int) $day->practice_ms < $goalMs) {
            return;
        }

        DB::table('practice_days')
            ->where('user_id', $user->id)
            ->where('local_date', $localDate)
            ->update(['qualified' => true, 'updated_at' => now()]);

        $summary->dailyGoalMet = true;
        $this->xp->award($user, 'daily_goal_met', "goal:{$user->id}:{$localDate}", 'Daily goal met', summary: $summary);

        $streak = $this->extendStreak($user, $localDate);
        $summary->streak = ['current' => $streak->current_length, 'extended' => true];

        if (in_array($streak->current_length, self::MILESTONES, true)) {
            $this->xp->award(
                $user,
                'streak_'.$streak->current_length,
                "streak:{$user->id}:{$streak->current_length}:".$streak->current_started_on?->toDateString(),
                $streak->current_length.'-day streak',
                summary: $summary,
            );
        }
    }

    private function extendStreak(User $user, string $localDate): UserStreak
    {
        $streak = UserStreak::query()->whereKey($user->id)->lockForUpdate()->first() ?? new UserStreak;
        $today = CarbonImmutable::parse($localDate);
        $last = $streak->last_practice_date?->toDateString();

        if ($last === $localDate) {
            return $streak;
        }

        if ($last !== null && $last === $today->subDay()->toDateString()) {
            $current = $streak->current_length + 1;
            $startedOn = $streak->current_started_on ?? $today;
        } else {
            $current = 1;
            $startedOn = $today;
        }

        $streak->forceFill([
            'user_id' => $user->id,
            'current_length' => $current,
            'longest_length' => max($streak->longest_length, $current),
            'last_practice_date' => $localDate,
            'current_started_on' => $startedOn,
        ])->save();

        return $streak;
    }
}
