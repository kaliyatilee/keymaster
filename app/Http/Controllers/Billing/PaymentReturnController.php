<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Billing\Checkout;
use App\Domain\Billing\Gateways\PaynowGateway;
use App\Domain\Billing\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

/**
 * Where gateways send the payer back, and where Paynow posts status
 * updates. Nothing here trusts the browser: every outcome is confirmed
 * with the gateway's API. The payment UUID in the URL is unguessable,
 * and these routes work even if the payer's session has expired.
 */
class PaymentReturnController extends Controller
{
    public function paypalReturn(Request $request, Payment $payment, Checkout $checkout): RedirectResponse
    {
        abort_unless($payment->gateway === 'paypal', 404);

        if ($request->query('token') !== null && $request->query('token') !== $payment->gateway_reference) {
            abort(404);
        }

        return $this->finish($payment, $checkout->confirm($payment));
    }

    public function paypalCancel(Payment $payment, PaymentService $payments): RedirectResponse
    {
        abort_unless($payment->gateway === 'paypal', 404);
        $payments->markFailed($payment, 'cancelled', 'Cancelled at PayPal.');

        return $this->finish($payment, $payment->status);
    }

    public function paynowReturn(Payment $payment, Checkout $checkout): RedirectResponse
    {
        abort_unless($payment->gateway === 'paynow', 404);

        return $this->finish($payment, $checkout->confirm($payment));
    }

    /** Server-to-server status update from Paynow. */
    public function paynowResult(Request $request, Payment $payment, PaynowGateway $paynow, Checkout $checkout): Response
    {
        abort_unless($payment->gateway === 'paynow', 404);

        if (! $paynow->isAuthentic($request->post())) {
            return response('Invalid hash', 400);
        }

        $checkout->confirm($payment);

        return response('OK');
    }

    private function finish(Payment $payment, string $status): RedirectResponse
    {
        [$type, $message] = match ($status) {
            'paid' => ['success', 'Payment received. Thank you!'],
            'cancelled' => ['info', 'Payment cancelled. You have not been charged.'],
            'failed' => ['error', 'The payment did not go through. You have not been charged.'],
            default => ['info', 'We are waiting for confirmation from the payment provider. This page will update when it arrives.'],
        };

        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        $target = $payment->purpose === 'certificate' ? route('certificates') : route('billing');

        return redirect()->to($target.($status === 'pending' ? '?payment='.$payment->uuid : ''));
    }
}
