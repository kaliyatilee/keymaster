<?php

namespace App\Domain\Billing;

use App\Models\Classroom;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;

final class BillingPresenter
{
    /**
     * Active plans for an audience, with their prices.
     *
     * @return list<array<string, mixed>>
     */
    public static function plans(string $audience): array
    {
        return array_values(Plan::query()
            ->where('audience', $audience)
            ->where('is_active', true)
            ->with(['prices' => fn ($q) => $q->where('is_active', true)->orderBy('period_months')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $plan) => [
                'key' => $plan->key,
                'name' => $plan->name,
                'description' => $plan->description,
                'free' => $plan->is_free,
                'limits' => $plan->limits,
                'prices' => $plan->prices->map(fn (PlanPrice $price) => [
                    'id' => $price->id,
                    'months' => $price->period_months,
                    'label' => $price->periodLabel(),
                    'amountCents' => $price->amount_cents,
                    'currency' => $price->currency,
                ])->values()->all(),
            ])
            ->all());
    }

    /**
     * @return array{classes: int, largestClass: int}
     */
    public static function individualUsage(User $teacher): array
    {
        $classes = Classroom::query()->where('teacher_id', $teacher->id)->whereNull('school_id')->whereNull('archived_at')->withCount('students')->get();

        return [
            'classes' => $classes->count(),
            'largestClass' => (int) $classes->max('students_count'),
        ];
    }

    /**
     * @return array{teachers: int, students: int}
     */
    public static function schoolUsage(School $school): array
    {
        return [
            'teachers' => SchoolUser::query()->where('school_id', $school->id)->where('status', 'active')->count(),
            'students' => $school->studentCount(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function payment(Payment $payment): array
    {
        return [
            'uuid' => $payment->uuid,
            'receiptNumber' => strtoupper(substr($payment->uuid, 0, 8)),
            'description' => $payment->description,
            'amountCents' => $payment->amount_cents,
            'currency' => $payment->currency,
            'gateway' => $payment->gateway,
            'status' => $payment->status,
            'createdAt' => $payment->created_at->toISOString(),
            'paidAt' => $payment->paid_at?->toISOString(),
        ];
    }
}
