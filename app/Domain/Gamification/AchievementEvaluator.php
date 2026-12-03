<?php

namespace App\Domain\Gamification;

use App\Models\Achievement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Unlocks achievements. Each achievement row names a criteria type this
 * class knows; admins can add achievements of an existing type without a
 * code change. Unlocks are unique per user and pay their XP once.
 */
class AchievementEvaluator
{
    public function __construct(private readonly XpLedger $xp) {}

    public function evaluate(User $user, RewardSummary $summary, ?int $sourceAttemptId = null): void
    {
        $unlocked = DB::table('user_achievements')->where('user_id', $user->id)->pluck('achievement_id')->all();

        $pending = Achievement::query()
            ->where('is_active', true)
            ->whereNotIn('id', $unlocked)
            ->orderBy('sort_order')
            ->get();

        foreach ($pending as $achievement) {
            if (! $this->isMet($user, $achievement->criteria)) {
                continue;
            }

            $inserted = DB::table('user_achievements')->insertOrIgnore([
                'user_id' => $user->id,
                'achievement_id' => $achievement->id,
                'source_attempt_id' => $sourceAttemptId,
                'unlocked_at' => now(),
            ]);

            if ($inserted === 0) {
                continue;
            }

            $summary->achievements[] = [
                'key' => $achievement->key,
                'name' => $achievement->name,
                'description' => $achievement->description,
                'icon' => $achievement->icon,
            ];

            $this->xp->award(
                $user,
                'achievement_unlocked',
                "achievement:{$achievement->id}:user:{$user->id}",
                'Achievement: '.$achievement->name,
                amount: $achievement->xp_reward,
                sourceType: 'achievement',
                sourceId: $achievement->id,
                summary: $summary,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $criteria
     */
    public function isMet(User $user, array $criteria): bool
    {
        $attempts = fn () => DB::table('typing_attempts')
            ->where('user_id', $user->id)
            ->where('validation_status', 'valid')
            ->where('completed', true);

        return match ($criteria['type'] ?? null) {
            'lessons_passed' => DB::table('lesson_progress')
                ->where('user_id', $user->id)
                ->where('status', 'passed')
                ->count() >= (int) ($criteria['count'] ?? 1),

            'lesson_completions' => $attempts()
                ->where('context_type', 'lesson')
                ->count() >= (int) ($criteria['count'] ?? 1),

            'net_wpm_reached' => $attempts()
                ->where('net_wpm', '>=', (float) ($criteria['wpm'] ?? 0))
                ->where('accuracy', '>=', (float) ($criteria['min_accuracy'] ?? 0))
                ->exists(),

            'accuracy_reached' => $attempts()
                ->where('chars_typed', '>=', (int) ($criteria['min_chars'] ?? 0))
                ->where('accuracy', '>=', (float) ($criteria['accuracy'] ?? 100))
                ->exists(),

            'perfect_lesson' => $attempts()
                ->where('context_type', 'lesson')
                ->where('chars_incorrect', 0)
                ->where('chars_typed', '>', 0)
                ->exists(),

            'streak_reached' => (int) DB::table('user_streaks')
                ->where('user_id', $user->id)
                ->value('longest_length') >= (int) ($criteria['days'] ?? 1),

            'challenges_qualified' => DB::table('challenge_attempts')
                ->where('user_id', $user->id)
                ->where('qualified', true)
                ->distinct()
                ->count('challenge_id') >= (int) ($criteria['count'] ?? 1),

            // Finished class competitions only, and only when enough
            // students took part for the placing to mean something.
            'competition_rank' => DB::table('competition_participants as cp')
                ->join('competitions as c', 'c.id', '=', 'cp.competition_id')
                ->where('cp.user_id', $user->id)
                ->where('c.status', 'finished')
                ->whereNotNull('cp.final_rank')
                ->where('cp.final_rank', '<=', (int) ($criteria['rank'] ?? 1))
                ->whereRaw(
                    '(select count(*) from competition_participants cp2 where cp2.competition_id = cp.competition_id and cp2.final_rank is not null) >= ?',
                    [(int) ($criteria['min_participants'] ?? 1)],
                )
                ->exists(),

            default => false,
        };
    }
}
