<?php

namespace App\Domain\Typing\Exceptions;

use RuntimeException;

/**
 * The session was already used or has expired.
 */
class TypingSessionUnavailable extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason === 'used'
            ? 'This attempt has already been submitted.'
            : 'This typing session has expired. Please start again.');
    }

    public function status(): int
    {
        return $this->reason === 'used' ? 409 : 410;
    }
}
