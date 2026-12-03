<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property int|null $school_id
 * @property string $purpose
 * @property int|null $plan_price_id
 * @property int|null $typing_attempt_id
 * @property string $gateway
 * @property string|null $gateway_reference
 * @property string|null $poll_url
 * @property int $amount_cents
 * @property string $currency
 * @property string $status
 * @property string $description
 * @property string|null $failure_reason
 * @property int|null $recorded_by
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $applied_at
 * @property CarbonInterface $created_at
 * @property-read User $user
 * @property-read School|null $school
 * @property-read PlanPrice|null $planPrice
 */
class Payment extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'school_id' => null,
        'plan_price_id' => null,
        'typing_attempt_id' => null,
        'gateway_reference' => null,
        'poll_url' => null,
        'currency' => 'USD',
        'status' => 'pending',
        'failure_reason' => null,
        'recorded_by' => null,
        'paid_at' => null,
        'applied_at' => null,
    ];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'paid_at' => 'datetime', 'applied_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** @return BelongsTo<PlanPrice, $this> */
    public function planPrice(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class);
    }

    /** "12.50" for gateways. */
    public function amountDecimal(): string
    {
        return number_format($this->amount_cents / 100, 2, '.', '');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
