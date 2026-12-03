<?php

namespace App\Domain\Challenges;

use App\Domain\Gamification\RewardSummary;
use App\Domain\Gamification\XpLedger;
use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Models\Challenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Links an attempt to its challenge. A completed, valid attempt that meets
 * the challenge's accuracy qualifies; XP is paid once per challenge.
 */
class ChallengeRecorder
{
    public function __construct(private readonly XpLedger $xp) {}

    public function record(User $user, TypingAttemptRecorded $event, RewardSummary $summary): void
    {
        $attempt = $event->attempt;

        if ($attempt->context_type !== 'challenge' || $attempt->context_id === null) {
            return;
        }

        $challenge = Challenge::query()->find($attempt->context_id);

        if ($challenge === null) {
            return;
        }

        $qualified = $event->counts()
            && $event->result->completed
            && ($event->result->accuracy ?? 0.0) >= $challenge->minAccuracy();

        DB::table('challenge_attempts')->insertOrIgnore([
            'challenge_id' => $challenge->id,
            'user_id' => $user->id,
            'typing_attempt_id' => $attempt->id,
            'qualified' => $qualified,
            'created_at' => now(),
        ]);

        if ($qualified) {
            $this->xp->award(
                $user,
                'challenge_completed',
                "challenge:{$challenge->id}:user:{$user->id}",
                ucfirst($challenge->category).' challenge',
                amount: $challenge->xp_reward,
                sourceType: 'challenge',
                sourceId: $challenge->id,
                summary: $summary,
            );
        }
    }
}
