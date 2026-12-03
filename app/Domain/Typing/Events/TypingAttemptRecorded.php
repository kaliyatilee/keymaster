<?php

namespace App\Domain\Typing\Events;

use App\Domain\Gamification\RewardSummary;
use App\Domain\Typing\AttemptVerdict;
use App\Domain\Typing\Replay\ReplayResult;
use App\Models\TypingAttempt;
use App\Models\TypingSession;

/**
 * Fired inside the submission transaction after an attempt is stored.
 * Listeners (progress, statistics, and from Phase 4 XP, streaks,
 * achievements and leaderboards) run synchronously so results are instant
 * and consistent.
 */
class TypingAttemptRecorded
{
    /** What the attempt earned (XP, level, achievements, streak, rank). */
    public RewardSummary $rewards;

    public function __construct(
        public TypingAttempt $attempt,
        public TypingSession $session,
        public ReplayResult $result,
        public AttemptVerdict $verdict,
    ) {
        $this->rewards = new RewardSummary;
    }

    /**
     * Counts towards statistics and progress: validated, long enough to
     * score, and not flagged.
     */
    public function counts(): bool
    {
        return $this->verdict->status === AttemptVerdict::VALID && $this->result->isScorable();
    }
}
