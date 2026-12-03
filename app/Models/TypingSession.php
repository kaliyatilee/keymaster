<?php

namespace App\Models;

use App\Domain\Typing\Replay\TypingRules;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A server-issued ticket for one attempt: the exact text, the rules and
 * when it was issued. An attempt can only be submitted against a session.
 *
 * @property string $id
 * @property int $user_id
 * @property string $context_type
 * @property int|null $context_id
 * @property string|null $mode
 * @property string $content_type
 * @property int|null $content_id
 * @property string $content_checksum
 * @property string $content_body
 * @property array{backspace: string, timeLimitMs: int|null, allowPause: bool} $rules
 * @property CarbonInterface $issued_at
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $consumed_at
 * @property-read TypingAttempt|null $attempt
 */
class TypingSession extends Model
{
    use HasUlids;

    public $timestamps = false;

    /** @var array<string, mixed> */
    protected $attributes = [
        'context_id' => null,
        'mode' => null,
        'content_id' => null,
        'consumed_at' => null,
    ];

    /** Millisecond precision: timing matters for validation. */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'rules' => 'array',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<TypingAttempt, $this> */
    public function attempt(): HasOne
    {
        return $this->hasOne(TypingAttempt::class, 'session_id');
    }

    public function typingRules(): TypingRules
    {
        return TypingRules::fromArray($this->rules);
    }

    public function isOpen(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }
}
