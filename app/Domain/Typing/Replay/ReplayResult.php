<?php

namespace App\Domain\Typing\Replay;

final class ReplayResult
{
    /**
     * @param  array<string, int>  $missedKeys
     */
    public function __construct(
        public readonly int $charsTyped,
        public readonly int $charsCorrect,
        public readonly int $charsIncorrect,
        public readonly int $corrections,
        public readonly int $elapsedMs,
        public readonly float $grossWpm,
        public readonly float $netWpm,
        public readonly ?float $accuracy,
        public readonly bool $completed,
        public readonly ?string $endReason,
        public readonly int $cursor,
        public readonly array $missedKeys = [],
    ) {}

    /**
     * The same shape as ReplayResult in the TypeScript engine.
     *
     * @return array{charsTyped: int, charsCorrect: int, charsIncorrect: int, corrections: int, elapsedMs: int, grossWpm: float, netWpm: float, accuracy: float|null, completed: bool, endReason: string|null, cursor: int}
     */
    public function toArray(): array
    {
        return [
            'charsTyped' => $this->charsTyped,
            'charsCorrect' => $this->charsCorrect,
            'charsIncorrect' => $this->charsIncorrect,
            'corrections' => $this->corrections,
            'elapsedMs' => $this->elapsedMs,
            'grossWpm' => $this->grossWpm,
            'netWpm' => $this->netWpm,
            'accuracy' => $this->accuracy,
            'completed' => $this->completed,
            'endReason' => $this->endReason,
            'cursor' => $this->cursor,
        ];
    }

    public function isScorable(): bool
    {
        return $this->elapsedMs >= Scoring::MIN_SCORABLE_MS && $this->charsTyped > 0;
    }
}
