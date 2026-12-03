<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $code
 * @property int $user_id
 * @property int $typing_attempt_id
 * @property int|null $payment_id
 * @property string $name
 * @property string $net_wpm
 * @property string $accuracy
 * @property int $duration_seconds
 * @property CarbonInterface $issued_at
 * @property CarbonInterface|null $revoked_at
 * @property-read User $user
 */
class Certificate extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['payment_id' => null, 'revoked_at' => null];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'revoked_at' => 'datetime', 'duration_seconds' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null;
    }
}
