<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $plan_id
 * @property int $period_months
 * @property int $amount_cents
 * @property string $currency
 * @property bool $is_active
 * @property-read Plan $plan
 */
class PlanPrice extends Model
{
    public const PERIODS = [1, 3, 12];

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['currency' => 'USD', 'is_active' => true];

    protected function casts(): array
    {
        return ['period_months' => 'integer', 'amount_cents' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function periodLabel(): string
    {
        return match ($this->period_months) {
            1 => '1 month',
            3 => '3 months',
            default => '1 year',
        };
    }
}
