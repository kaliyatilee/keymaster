<?php

namespace App\Domain\Billing;

use App\Domain\Admin\AuditLogger;
use App\Domain\Billing\Notifications\PaymentReceived;
use App\Domain\Certificates\CertificateIssuer;
use App\Models\Payment;
use App\Models\PlanPrice;
use App\Models\School;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates payments and applies them exactly once, whichever of the
 * browser return, the gateway's server notification or an admin gets
 * there first.
 */
class PaymentService
{
    public function __construct(
        private readonly SubscriptionManager $subscriptions,
        private readonly CertificateIssuer $certificates,
        private readonly AuditLogger $audit,
    ) {}

    public function forPlan(User $payer, PlanPrice $price, string $gateway, ?School $school = null): Payment
    {
        $price->loadMissing('plan');

        return $this->create($payer, $gateway, [
            'school_id' => $school?->id,
            'purpose' => 'subscription',
            'plan_price_id' => $price->id,
            'amount_cents' => $price->amount_cents,
            'currency' => $price->currency,
            'description' => config('app.name').' '.$price->plan->name.' – '.$price->periodLabel().($school !== null ? ' ('.$school->name.')' : ''),
        ]);
    }

    public function forCertificate(User $payer, TypingAttempt $attempt, string $gateway): Payment
    {
        return $this->create($payer, $gateway, [
            'purpose' => 'certificate',
            'typing_attempt_id' => $attempt->id,
            'amount_cents' => CertificateIssuer::priceCents(),
            'currency' => 'USD',
            'description' => config('app.name').' typing certificate',
        ]);
    }

    /**
     * Marks the payment paid and delivers what was bought. Safe to call
     * any number of times. Returns true only the first time.
     */
    public function markPaid(Payment $payment, ?User $recordedBy = null): bool
    {
        $applied = DB::transaction(function () use ($payment, $recordedBy) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->applied_at !== null) {
                return false;
            }

            $this->deliver($locked);

            $locked->forceFill([
                'status' => 'paid',
                'paid_at' => $locked->paid_at ?? now(),
                'applied_at' => now(),
                'recorded_by' => $recordedBy?->id ?? $locked->recorded_by,
                'failure_reason' => null,
            ])->save();

            $this->audit->record('payment.paid', $locked, new: [
                'gateway' => $locked->gateway,
                'amount_cents' => $locked->amount_cents,
                'purpose' => $locked->purpose,
            ], actor: $recordedBy ?? $locked->user);

            $payment->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($applied && $payment->user->email !== null) {
            $payment->user->notify(new PaymentReceived($payment));
        }

        return $applied;
    }

    public function markFailed(Payment $payment, string $status, string $reason): void
    {
        Payment::query()
            ->whereKey($payment->id)
            ->where('status', 'pending')
            ->update(['status' => $status, 'failure_reason' => mb_substr($reason, 0, 300), 'updated_at' => now()]);

        $payment->refresh();
    }

    private function deliver(Payment $payment): void
    {
        if ($payment->purpose === 'certificate') {
            $attempt = TypingAttempt::query()->whereKey((int) $payment->typing_attempt_id)->firstOrFail();
            $this->certificates->issue($attempt, $payment);

            return;
        }

        $price = PlanPrice::query()->with('plan')->whereKey((int) $payment->plan_price_id)->firstOrFail();
        $school = $payment->school_id !== null ? School::query()->find($payment->school_id) : null;

        $this->subscriptions->extend($price->plan, $price->period_months, $school === null ? $payment->user : null, $school);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function create(User $payer, string $gateway, array $attributes): Payment
    {
        $payment = new Payment;
        $payment->forceFill([
            'uuid' => (string) Str::uuid(),
            'user_id' => $payer->id,
            'gateway' => $gateway,
            ...$attributes,
        ])->save();

        return $payment->refresh();
    }
}
