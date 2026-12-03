<?php

namespace App\Domain\Typing\Replay;

use InvalidArgumentException;

/**
 * Mirrors TypingRules in resources/js/features/typing/engine/types.ts.
 */
final class TypingRules
{
    public const BACKSPACE_MODES = ['allowed', 'blocked', 'errors_only'];

    public function __construct(
        public readonly string $backspace = 'allowed',
        public readonly ?int $timeLimitMs = null,
        public readonly bool $allowPause = false,
    ) {
        if (! in_array($backspace, self::BACKSPACE_MODES, true)) {
            throw new InvalidArgumentException("Unknown backspace mode [{$backspace}].");
        }

        if ($timeLimitMs !== null && $timeLimitMs <= 0) {
            throw new InvalidArgumentException('The time limit must be positive.');
        }
    }

    /**
     * @param  array{backspace?: string, timeLimitMs?: int|null, allowPause?: bool}  $rules
     */
    public static function fromArray(array $rules): self
    {
        return new self(
            backspace: $rules['backspace'] ?? 'allowed',
            timeLimitMs: isset($rules['timeLimitMs']) ? (int) $rules['timeLimitMs'] : null,
            allowPause: (bool) ($rules['allowPause'] ?? false),
        );
    }

    /**
     * @return array{backspace: string, timeLimitMs: int|null, allowPause: bool}
     */
    public function toArray(): array
    {
        return [
            'backspace' => $this->backspace,
            'timeLimitMs' => $this->timeLimitMs,
            'allowPause' => $this->allowPause,
        ];
    }
}
