<?php

namespace App\Domain\Typing;

final class AttemptVerdict
{
    public const VALID = 'valid';

    public const FLAGGED = 'flagged';

    public const REJECTED = 'rejected';

    /**
     * @param  list<string>  $flags
     */
    public function __construct(
        public readonly string $status,
        public readonly array $flags = [],
    ) {}

    public function isRejected(): bool
    {
        return $this->status === self::REJECTED;
    }
}
