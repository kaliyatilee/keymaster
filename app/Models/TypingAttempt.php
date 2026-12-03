<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Append-only. Created once by SubmitTypingAttempt with server-computed
 * values; the runtime database account cannot UPDATE or DELETE it.
 *
 * @property int $id
 * @property int $user_id
 * @property string $session_id
 * @property string $context_type
 * @property int|null $context_id
 * @property string $content_type
 * @property int|null $content_id
 * @property CarbonInterface $started_at
 * @property CarbonInterface $ended_at
 * @property int $elapsed_ms
 * @property int $chars_typed
 * @property int $chars_correct
 * @property int $chars_incorrect
 * @property int $corrections
 * @property string $gross_wpm
 * @property string $net_wpm
 * @property string|null $accuracy
 * @property bool $completed
 * @property string $validation_status
 * @property list<string>|null $validation_flags
 * @property array<string, int>|null $missed_keys
 * @property CarbonInterface $created_at
 * @property-read TypingSession $session
 */
class TypingAttempt extends Model
{
    public const UPDATED_AT = null;

    /** Millisecond precision: timing matters for validation. */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
            'completed' => 'boolean',
            'validation_flags' => 'array',
            'missed_keys' => 'array',
            'elapsed_ms' => 'integer',
            'chars_typed' => 'integer',
            'chars_correct' => 'integer',
            'chars_incorrect' => 'integer',
            'corrections' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<TypingSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TypingSession::class, 'session_id');
    }

    /** @return HasOne<TypingAttemptLog, $this> */
    public function log(): HasOne
    {
        return $this->hasOne(TypingAttemptLog::class, 'attempt_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->where('validation_status', 'valid');
    }

    public function isValid(): bool
    {
        return $this->validation_status === 'valid';
    }
}
