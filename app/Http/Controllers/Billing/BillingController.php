<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Billing\BillingPresenter;
use App\Domain\Billing\Checkout;
use App\Domain\Billing\Entitlements;
use App\Domain\Billing\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PlanPrice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Plans and payments for teachers: their own plan, or their school's plan
 * if they are a school administrator.
 */
class BillingController extends Controller
{
    public function index(Request $request, Entitlements $entitlements, Checkout $checkout): Response
    {
        /** @var User $user */
        $user = $request->user();

        $school = $entitlements->schoolOf($user);
        $adminSchool = $school !== null && $school->isAdmin($user) ? $school : null;

        return Inertia::render('billing/index', [
            'individual' => $school === null ? [
                'current' => $entitlements->forUser($user)->toArray(),
                'usage' => BillingPresenter::individualUsage($user),
                'plans' => BillingPresenter::plans('individual'),
            ] : null,
            'school' => $school !== null ? [
                'id' => $school->id,
                'name' => $school->name,
                'isAdmin' => $adminSchool !== null,
                'current' => $entitlements->forSchool($school)->toArray(),
                'usage' => BillingPresenter::schoolUsage($school),
                'plans' => $adminSchool !== null ? BillingPresenter::plans('school') : [],
            ] : null,
            'gateways' => $checkout->availableGateways(),
            'payments' => Payment::query()->where('user_id', $user->id)->latest('id')->limit(20)->get()
                ->map(fn (Payment $p) => BillingPresenter::payment($p))->values()->all(),
            'pendingPayment' => $request->query('payment'),
        ]);
    }

    public function checkout(Request $request, Entitlements $entitlements, PaymentService $payments, Checkout $checkout): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'plan_price_id' => ['required', 'integer'],
            'gateway' => ['required', Rule::in(['paypal', 'paynow'])],
        ]);

        $price = PlanPrice::query()->with('plan')->where('is_active', true)->whereKey((int) $data['plan_price_id'])->firstOrFail();
        abort_unless($price->plan->is_active && ! $price->plan->is_free, 404);

        $school = null;

        if ($price->plan->audience === 'school') {
            $school = $entitlements->adminSchoolOf($user);

            if ($school === null) {
                throw ValidationException::withMessages(['plan_price_id' => 'Only a school administrator can buy a school plan.']);
            }
        } elseif ($entitlements->schoolOf($user) !== null) {
            throw ValidationException::withMessages(['plan_price_id' => 'Your classes use your school\'s plan, so you do not need your own.']);
        }

        $payment = $payments->forPlan($user, $price, (string) $data['gateway'], $school);

        return Inertia::location($checkout->start($payment));
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($payment->user_id === $user->id || $user->hasPermission('monetisation.manage'), 404);

        $payment->load(['user', 'school']);

        return Inertia::render('billing/receipt', [
            'payment' => BillingPresenter::payment($payment) + [
                'payer' => ['name' => $payment->user->name, 'email' => $payment->user->email],
                'school' => $payment->school?->name,
                'reference' => $payment->gateway_reference,
            ],
            'seller' => ['name' => config('app.name'), 'url' => config('app.url')],
        ]);
    }
}
