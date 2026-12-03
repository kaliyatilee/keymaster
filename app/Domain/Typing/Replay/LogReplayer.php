<?php

namespace App\Domain\Typing\Replay;

/**
 * Recomputes an attempt from its keystroke log. This is a line-for-line
 * port of applyEvent() in resources/js/features/typing/engine/replay.ts;
 * the shared fixtures in tests/fixtures/scoring keep the two identical.
 *
 * The server always stores what this class computes, never numbers sent by
 * the browser.
 */
final class LogReplayer
{
    /** @var list<string> */
    private array $target;

    private int $cursor = 0;

    /** @var array<int, string> 'correct'|'incorrect' per typed position */
    private array $charStates = [];

    private int $charsTyped = 0;

    private int $charsCorrect = 0;

    private int $charsIncorrect = 0;

    private int $corrections = 0;

    private ?int $firstT = null;

    private ?int $lastT = null;

    private ?int $endT = null;

    private int $pausedMs = 0;

    private ?int $pauseStartedAt = null;

    private ?string $endReason = null;

    /** @var array<string, int> */
    private array $missedKeys = [];

    public function __construct(string $target, private readonly TypingRules $rules)
    {
        $this->target = mb_str_split($target);
    }

    /**
     * @param  list<mixed>  $events
     */
    public static function run(string $target, TypingRules $rules, array $events): ReplayResult
    {
        $replayer = new self($target, $rules);

        foreach ($events as $event) {
            $replayer->apply($event);
        }

        return $replayer->result();
    }

    public function apply(mixed $event): void
    {
        if ($this->endReason !== null) {
            return;
        }

        if (! is_array($event) || ! array_is_list($event) || count($event) < 2 || count($event) > 3) {
            throw new InvalidLogException('Each event must be [time, kind] or [time, kind, char].');
        }

        [$t, $kind] = $event;

        if (! is_int($t) || $t < 0) {
            throw new InvalidLogException('Event time must be a non-negative integer.');
        }

        if ($this->lastT !== null && $t < $this->lastT) {
            throw new InvalidLogException('Event times must not go backwards.');
        }

        if ($this->rules->timeLimitMs !== null
            && $this->firstT !== null
            && $this->pauseStartedAt === null
            && $this->activeAt($t) >= $this->rules->timeLimitMs) {
            $this->endT = $this->firstT + $this->pausedMs + $this->rules->timeLimitMs;
            $this->endReason = 'time';
            $this->lastT = $t;

            return;
        }

        $this->lastT = $t;

        switch ($kind) {
            case 'c':
                $char = $event[2] ?? null;

                if (! is_string($char) || mb_strlen($char) !== 1) {
                    throw new InvalidLogException('A character event must hold exactly one character.');
                }

                if ($this->pauseStartedAt !== null) {
                    throw new InvalidLogException('Typing while paused.');
                }

                if ($this->cursor >= count($this->target)) {
                    return;
                }

                $this->firstT ??= $t;

                $expected = $this->target[$this->cursor];
                $this->charsTyped++;

                if ($char === $expected) {
                    $this->charsCorrect++;
                    $this->charStates[$this->cursor] = 'correct';
                } else {
                    $this->charsIncorrect++;
                    $this->charStates[$this->cursor] = 'incorrect';
                    $this->missedKeys[$expected] = ($this->missedKeys[$expected] ?? 0) + 1;
                }

                $this->cursor++;

                if ($this->cursor >= count($this->target)) {
                    $this->endT = $t;
                    $this->endReason = 'finished';
                }

                return;

            case 'b':
                if ($this->pauseStartedAt !== null) {
                    throw new InvalidLogException('Typing while paused.');
                }

                if ($this->cursor === 0 || $this->rules->backspace === 'blocked') {
                    return;
                }

                if ($this->rules->backspace === 'errors_only'
                    && ($this->charStates[$this->cursor - 1] ?? null) !== 'incorrect') {
                    return;
                }

                $this->cursor--;
                $this->charStates = array_slice($this->charStates, 0, $this->cursor);
                $this->corrections++;

                return;

            case 'p':
                if ($this->rules->allowPause && $this->firstT !== null && $this->pauseStartedAt === null) {
                    $this->pauseStartedAt = $t;
                }

                return;

            case 'r':
                if ($this->pauseStartedAt !== null) {
                    $this->pausedMs += $t - $this->pauseStartedAt;
                    $this->pauseStartedAt = null;
                }

                return;

            case 'e':
                if ($this->pauseStartedAt !== null) {
                    $this->pausedMs += $t - $this->pauseStartedAt;
                    $this->pauseStartedAt = null;
                }

                if ($this->firstT !== null) {
                    $limitEnd = $this->rules->timeLimitMs !== null
                        ? $this->firstT + $this->pausedMs + $this->rules->timeLimitMs
                        : PHP_INT_MAX;
                    $this->endT = min($t, $limitEnd);
                    $this->endReason = $t >= $limitEnd ? 'time' : 'stopped';
                } else {
                    $this->endReason = 'stopped';
                }

                return;

            default:
                throw new InvalidLogException('Unknown event kind.');
        }
    }

    public function result(): ReplayResult
    {
        $elapsed = $this->elapsedMs();

        return new ReplayResult(
            charsTyped: $this->charsTyped,
            charsCorrect: $this->charsCorrect,
            charsIncorrect: $this->charsIncorrect,
            corrections: $this->corrections,
            elapsedMs: $elapsed,
            grossWpm: Scoring::wpm($this->charsTyped, $elapsed),
            netWpm: Scoring::wpm($this->charsCorrect, $elapsed),
            accuracy: Scoring::accuracy($this->charsCorrect, $this->charsTyped),
            completed: $this->endReason === 'finished' || $this->endReason === 'time',
            endReason: $this->endReason,
            cursor: $this->cursor,
            missedKeys: $this->missedKeys,
        );
    }

    private function activeAt(int $t): int
    {
        if ($this->firstT === null) {
            return 0;
        }

        $openPause = $this->pauseStartedAt !== null ? $t - $this->pauseStartedAt : 0;

        return $t - $this->firstT - $this->pausedMs - $openPause;
    }

    private function elapsedMs(): int
    {
        if ($this->firstT === null) {
            return 0;
        }

        $end = $this->endT ?? $this->lastT ?? $this->firstT;

        return max(0, $end - $this->firstT - $this->pausedMs);
    }
}
