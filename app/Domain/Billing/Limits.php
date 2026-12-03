<?php

namespace App\Domain\Billing;

use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;

/**
 * What a user or a school may do right now: their current paid plan, or
 * the free plan when nothing is active. A limit of null means unlimited.
 */
final class Limits
{
    public function __construct(
        public readonly Plan $plan,
        public readonly ?Subscription $subscription = null,
        public readonly ?School $school = null,
    ) {}

    public function max(string $key): ?int
    {
        $value = $this->plan->limits[$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    public function allows(string $key): bool
    {
        return (bool) ($this->plan->limits[$key] ?? false);
    }

    public function isPaid(): bool
    {
        return $this->subscription !== null && ! $this->plan->is_free;
    }

    /**
     * @return array{plan: string, planName: string, paid: bool, endsAt: string|null, limits: array<string, int|bool|null>}
     */
    public function toArray(): array
    {
        return [
            'plan' => $this->plan->key,
            'planName' => $this->plan->name,
            'paid' => $this->isPaid(),
            'endsAt' => $this->subscription?->ends_at->toISOString(),
            'limits' => $this->plan->limits,
        ];
    }
}
