<?php

namespace App\Domain\Billing;

use App\Domain\Billing\Notifications\SubscriptionEnding;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Prepaid subscriptions. Paying for the same plan adds the period to the
 * end of the current one; paying for a different plan starts it today
 * (the old one is cancelled; there is no proration).
 */
class SubscriptionManager
{
    public function extend(Plan $plan, int $months, ?User $user = null, ?School $school = null): Subscription
    {
        return DB::transaction(function () use ($plan, $months, $user, $school) {
            $current = Subscription::query()
                ->where('status', 'active')
                ->where($school !== null ? 'school_id' : 'user_id', $school !== null ? $school->id : $user?->id)
                ->lockForUpdate()
                ->latest('ends_at')
                ->first();

            if ($current !== null && $current->plan_id === $plan->id && $current->ends_at->isFuture()) {
                $current->forceFill([
                    'ends_at' => $current->ends_at->addMonthsNoOverflow($months),
                    'reminded_at' => null,
                ])->save();

                return $current;
            }

            $current?->forceFill(['status' => $current->ends_at->isFuture() ? 'cancelled' : 'expired'])->save();

            $subscription = new Subscription;
            $subscription->forceFill([
                'user_id' => $school !== null ? null : $user?->id,
                'school_id' => $school?->id,
                'plan_id' => $plan->id,
                'starts_at' => now(),
                'ends_at' => now()->addMonthsNoOverflow($months),
            ])->save();

            return $subscription;
        });
    }

    /** Marks finished subscriptions as expired. Returns how many. */
    public function expireFinished(): int
    {
        return Subscription::query()
            ->where('status', 'active')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);
    }

    /**
     * Emails the people who pay, 7 days before a plan ends (once per
     * period; renewing resets it).
     */
    public function sendReminders(): int
    {
        $sent = 0;

        Subscription::query()
            ->where('status', 'active')
            ->whereNull('reminded_at')
            ->whereBetween('ends_at', [now(), now()->addDays(7)])
            ->with(['plan', 'user', 'school'])
            ->each(function (Subscription $subscription) use (&$sent) {
                foreach ($this->payers($subscription) as $payer) {
                    $payer->notify(new SubscriptionEnding($subscription));
                }

                $subscription->forceFill(['reminded_at' => now()])->save();
                $sent++;
            });

        return $sent;
    }

    /**
     * @return Collection<int, User>
     */
    private function payers(Subscription $subscription): Collection
    {
        if ($subscription->school_id !== null) {
            return User::query()
                ->whereIn('id', SchoolUser::query()
                    ->where('school_id', $subscription->school_id)
                    ->where('role', 'admin')
                    ->where('status', 'active')
                    ->select('user_id'))
                ->whereNotNull('email')
                ->get();
        }

        return $subscription->user !== null && $subscription->user->email !== null
            ? new Collection([$subscription->user])
            : new Collection;
    }
}
