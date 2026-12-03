<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Billing\BillingPresenter;
use App\Domain\Billing\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PlanPrice;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Payments overview and manual payments (bank transfer, cash, invoices)
 * recorded by an administrator. Manual payments go through the same
 * idempotent code as gateway payments and are audited.
 */
class BillingAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), ['pending', 'paid', 'failed', 'cancelled'], true) ? (string) $request->query('status') : null;

        return Inertia::render('admin/billing', [
            'payments' => Payment::query()
                ->with(['user:id,username,name', 'school:id,name'])
                ->when($status !== null, fn ($q) => $q->where('status', $status))
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(fn (Payment $p) => BillingPresenter::payment($p) + [
                    'payer' => $p->user->username,
                    'school' => $p->school?->name,
                ])->values()->all(),
            'status' => $status,
            'totals' => [
                'paidThisMonthCents' => (int) Payment::query()->where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount_cents'),
                'activeSubscriptions' => Subscription::query()->current()->count(),
            ],
            'expiringSoon' => Subscription::query()->current()->where('ends_at', '<=', now()->addDays(14))
                ->with(['plan', 'user:id,username', 'school:id,name'])->orderBy('ends_at')->limit(20)->get()
                ->map(fn (Subscription $s) => [
                    'id' => $s->id,
                    'plan' => $s->plan->name,
                    'owner' => $s->school !== null ? $s->school->name : ($s->user->username ?? '—'),
                    'endsAt' => $s->ends_at->toISOString(),
                ])->values()->all(),
            'prices' => PlanPrice::query()->with('plan')->where('is_active', true)->get()
                ->map(fn (PlanPrice $p) => [
                    'id' => $p->id,
                    'label' => $p->plan->name.' – '.$p->periodLabel().' ('.$p->currency.' '.number_format($p->amount_cents / 100, 2).')',
                    'audience' => $p->plan->audience,
                ])->values()->all(),
        ]);
    }

    public function record(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'plan_price_id' => ['required', 'integer'],
            'username' => ['required_without:school_id', 'nullable', 'string'],
            'school_id' => ['required_without:username', 'nullable', 'integer'],
            'reference' => ['required', 'string', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'method' => ['required', Rule::in(['bank_transfer', 'cash', 'other'])],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $price = PlanPrice::query()->with('plan')->whereKey((int) $data['plan_price_id'])->firstOrFail();

        if ($price->plan->audience === 'school') {
            $school = School::query()->whereKey((int) ($data['school_id'] ?? 0))->first()
                ?? throw ValidationException::withMessages(['school_id' => 'Choose the school this payment is for.']);
            $payer = $school->owner ?? $admin;
        } else {
            $school = null;
            $payer = User::query()->where('username', Str::lower((string) ($data['username'] ?? '')))->first()
                ?? throw ValidationException::withMessages(['username' => 'No user with that username.']);
        }

        $payment = $payments->forPlan($payer, $price, 'manual', $school);
        $payment->forceFill([
            'gateway_reference' => mb_substr($data['method'].':'.$data['reference'], 0, 100),
            'amount_cents' => isset($data['amount']) ? (int) round(((float) $data['amount']) * 100) : $payment->amount_cents,
        ])->save();
        $payments->markPaid($payment, $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment recorded and plan applied.']);

        return back();
    }
}
