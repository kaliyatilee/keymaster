<?php

namespace App\Domain\Typing;

use App\Domain\Typing\Replay\ReplayResult;
use App\Models\TypingAttempt;

final class AttemptOutcome
{
    /**
     * @param  list<string>  $flags
     */
    private function __construct(
        public readonly string $status,
        public readonly ?TypingAttempt $attempt = null,
        public readonly ?ReplayResult $result = null,
        public readonly array $flags = [],
    ) {}

    public static function recorded(TypingAttempt $attempt, ReplayResult $result, AttemptVerdict $verdict): self
    {
        return new self('recorded', $attempt, $result, $verdict->flags);
    }

    /**
     * @param  list<string>  $flags
     */
    public static function rejected(array $flags): self
    {
        return new self('rejected', flags: $flags);
    }

    public static function empty(): self
    {
        return new self('empty');
    }
}
