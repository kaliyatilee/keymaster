<?php

namespace App\Domain\Gamification;

/**
 * Everything one attempt earned, collected by the gamification services
 * and returned with the attempt result.
 */
final class RewardSummary
{
    /** @var list<array{key: string, label: string, amount: int}> */
    public array $xp = [];

    /** @var array{number: int, name: string}|null */
    public ?array $levelUp = null;

    /** @var list<array{key: string, name: string, description: string, icon: string}> */
    public array $achievements = [];

    /** @var array{current: int, extended: bool}|null */
    public ?array $streak = null;

    public bool $dailyGoalMet = false;

    /** @var array{board: string, rank: int}|null */
    public ?array $leaderboard = null;

    public function addXp(string $key, string $label, int $amount): void
    {
        $this->xp[] = ['key' => $key, 'label' => $label, 'amount' => $amount];
    }

    public function totalXp(): int
    {
        return array_sum(array_column($this->xp, 'amount'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'xp' => $this->xp,
            'totalXp' => $this->totalXp(),
            'levelUp' => $this->levelUp,
            'achievements' => $this->achievements,
            'streak' => $this->streak,
            'dailyGoalMet' => $this->dailyGoalMet,
            'leaderboard' => $this->leaderboard,
        ];
    }
}
