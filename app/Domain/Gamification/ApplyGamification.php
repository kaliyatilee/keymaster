<?php

namespace App\Domain\Gamification;

use App\Domain\Challenges\ChallengeRecorder;
use App\Domain\Leaderboards\LeaderboardWriter;
use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Models\User;

/**
 * Runs the gamification steps for an attempt in a fixed order, inside the
 * submission transaction, after lesson progress and statistics are saved:
 *
 *   practice day & streak -> challenge -> leaderboards -> attempt XP
 *   -> achievements (which may pay XP and level the user up)
 *
 * Flagged or unscorable attempts earn nothing. Everything earned is put on
 * the event's RewardSummary for the results screen.
 */
class ApplyGamification
{
    public function __construct(
        private readonly PracticeTracker $practice,
        private readonly ChallengeRecorder $challenges,
        private readonly LeaderboardWriter $leaderboards,
        private readonly AttemptXp $attemptXp,
        private readonly AchievementEvaluator $achievements,
    ) {}

    public function handle(TypingAttemptRecorded $event): void
    {
        $user = User::query()->with('profile')->find($event->attempt->user_id);

        if ($user === null) {
            return;
        }

        // Challenge attempts are recorded even when they don't qualify.
        $this->challenges->record($user, $event, $event->rewards);

        if (! $event->counts()) {
            return;
        }

        $this->practice->record($user, $event->attempt, $event->rewards);
        $this->leaderboards->record($event, $event->rewards);
        $this->attemptXp->award($user, $event, $event->rewards);
        $this->achievements->evaluate($user, $event->rewards, $event->attempt->id);
    }
}
