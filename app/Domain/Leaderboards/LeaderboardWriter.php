<?php

namespace App\Domain\Leaderboards;

use App\Domain\Gamification\RewardSummary;
use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Models\Leaderboard;
use App\Models\LeaderboardEntry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each user's best eligible result per board and period.
 *
 * Eligible: validated (not flagged), completed, accuracy at or above the
 * board's minimum, and from a context the board accepts (timed tests and
 * challenges: everyone types comparable text under the same rules).
 *
 * "Better" means: higher net WPM; if equal, higher accuracy; if still
 * equal, the existing (earlier) result stays.
 */
class LeaderboardWriter
{
    public function __construct(private readonly LeaderboardQuery $query) {}

    public function record(TypingAttemptRecorded $event, RewardSummary $summary): void
    {
        $attempt = $event->attempt;
        $result = $event->result;

        if (! $event->counts() || ! $result->completed || $result->accuracy === null) {
            return;
        }

        foreach ($this->boards() as $board) {
            if (! in_array($attempt->context_type, $board->eligible_contexts, true)
                || $result->accuracy < (float) $board->min_accuracy) {
                continue;
            }

            if ($board->scope === 'challenge' && $attempt->context_type !== 'challenge') {
                continue;
            }

            $periodKey = PeriodKey::for($board->period, $attempt->ended_at);
            $scopeIds = match ($board->scope) {
                'challenge' => [(int) $attempt->context_id],
                'class' => $this->activeClassIds($attempt->user_id),
                default => [0],
            };

            foreach ($scopeIds as $scopeId) {
                $this->upsertBest($board, $scopeId, $periodKey, $attempt->user_id, $result->netWpm, $result->accuracy, $attempt->id, $attempt->ended_at);
            }

            if ($board->key === 'global_weekly') {
                $rank = $this->query->rankOf($board, 0, $periodKey, $attempt->user_id);

                if ($rank !== null) {
                    $summary->leaderboard = ['board' => $board->title, 'rank' => $rank];
                }
            }
        }
    }

    private function upsertBest(
        Leaderboard $board,
        int $scopeId,
        string $periodKey,
        int $userId,
        float $score,
        float $accuracy,
        int $attemptId,
        \DateTimeInterface $achievedAt,
        bool $retry = true,
    ): void {
        $entry = LeaderboardEntry::query()
            ->where('leaderboard_id', $board->id)
            ->where('scope_id', $scopeId)
            ->where('period_key', $periodKey)
            ->where('user_id', $userId)
            ->lockForUpdate()
            ->first();

        if ($entry !== null) {
            $better = $score > (float) $entry->score
                || ($score === (float) $entry->score && $accuracy > (float) $entry->accuracy);

            if ($better) {
                $entry->forceFill([
                    'score' => $score,
                    'accuracy' => $accuracy,
                    'achieved_at' => $achievedAt,
                    'typing_attempt_id' => $attemptId,
                ])->save();
            }

            return;
        }

        try {
            (new LeaderboardEntry)->forceFill([
                'leaderboard_id' => $board->id,
                'scope_id' => $scopeId,
                'period_key' => $periodKey,
                'user_id' => $userId,
                'score' => $score,
                'accuracy' => $accuracy,
                'achieved_at' => $achievedAt,
                'typing_attempt_id' => $attemptId,
            ])->save();
        } catch (UniqueConstraintViolationException $e) {
            // Another request inserted first; compare against it instead.
            if (! $retry) {
                throw $e;
            }

            $this->upsertBest($board, $scopeId, $periodKey, $userId, $score, $accuracy, $attemptId, $achievedAt, false);
        }
    }

    /**
     * Class boards: one entry per class the student is an active member of.
     *
     * @return list<int>
     */
    private function activeClassIds(int $userId): array
    {
        return array_values(DB::table('class_members')
            ->join('classes', 'classes.id', '=', 'class_members.class_id')
            ->where('class_members.user_id', $userId)
            ->where('class_members.role', 'student')
            ->where('class_members.status', 'active')
            ->whereNull('classes.archived_at')
            ->whereNull('classes.deleted_at')
            ->pluck('classes.id')
            ->map(fn ($id): int => (int) $id)
            ->all());
    }

    /**
     * @return Collection<int, Leaderboard>
     */
    private function boards(): Collection
    {
        return Leaderboard::query()->where('is_active', true)->orderBy('sort_order')->get();
    }
}
