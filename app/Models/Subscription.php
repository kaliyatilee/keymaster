<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A prepaid plan for one user or one school.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $school_id
 * @property int $plan_id
 * @property string $status
 * @property CarbonInterface $starts_at
 * @property CarbonInterface $ends_at
 * @property CarbonInterface|null $reminded_at
 * @property-read Plan $plan
 * @property-read User|null $user
 * @property-read School|null $school
 */
class Subscription extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['user_id' => null, 'school_id' => null, 'status' => 'active', 'reminded_at' => null];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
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

    /**
     * @param  Builder<self>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }
}
