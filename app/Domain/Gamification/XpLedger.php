<?php

namespace App\Domain\Gamification;

use App\Models\User;
use App\Models\XpRule;
use Illuminate\Support\Facades\DB;

/**
 * The only way XP is ever granted. Each award has a unique idempotency
 * key, so a retried request, a double click or a replayed event can never
 * pay twice. The ledger is append-only; balances are cached in
 * user_statistics.xp_total in the same transaction.
 */
class XpLedger
{
    /** @var array<string, XpRule|null> */
    private array $rules = [];

    public function __construct(private readonly LevelCalculator $levels) {}

    /**
     * @return int XP actually credited (0 when inactive, capped or already awarded)
     */
    public function award(
        User $user,
        string $ruleKey,
        string $idempotencyKey,
        string $label,
        ?int $amount = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?RewardSummary $summary = null,
    ): int {
        $rule = $this->rule($ruleKey);

        if ($rule === null) {
            return 0;
        }

        $amount ??= $rule->xp_amount;

        if ($rule->daily_cap !== null) {
            $amount = min($amount, $rule->daily_cap - $this->earnedToday($user, $ruleKey));
        }

        if ($amount <= 0) {
            return 0;
        }

        $inserted = DB::table('xp_transactions')->insertOrIgnore([
            'user_id' => $user->id,
            'amount' => $amount,
            'rule_key' => $ruleKey,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'idempotency_key' => $idempotencyKey,
            'created_at' => now(),
        ]);

        if ($inserted === 0) {
            return 0;
        }

        DB::table('user_statistics')
            ->where('user_id', $user->id)
            ->increment('xp_total', $amount, ['updated_at' => now()]);

        $summary?->addXp($ruleKey, $label, $amount);

        $levelUp = $this->levels->sync($user);

        if ($levelUp !== null && $summary !== null) {
            $summary->levelUp = $levelUp;
        }

        return $amount;
    }

    /**
     * XP from one rule since midnight in the user's own timezone.
     */
    private function earnedToday(User $user, string $ruleKey): int
    {
        return (int) DB::table('xp_transactions')
            ->where('user_id', $user->id)
            ->where('rule_key', $ruleKey)
            ->where('created_at', '>=', now($user->timezone)->startOfDay()->utc())
            ->sum('amount');
    }

    private function rule(string $key): ?XpRule
    {
        if (! array_key_exists($key, $this->rules)) {
            $this->rules[$key] = XpRule::query()->where('key', $key)->where('is_active', true)->first();
        }

        return $this->rules[$key];
    }
}
