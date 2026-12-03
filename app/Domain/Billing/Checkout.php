<?php

namespace App\Domain\Billing;

use App\Domain\Billing\Gateways\GatewayException;
use App\Domain\Billing\Gateways\PaynowGateway;
use App\Domain\Billing\Gateways\PayPalGateway;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;

/**
 * Sends a pending payment to its gateway and confirms it when the payer
 * returns or the gateway notifies us.
 */
class Checkout
{
    public function __construct(
        private readonly PayPalGateway $paypal,
        private readonly PaynowGateway $paynow,
        private readonly PaymentService $payments,
    ) {}

    /** @return list<string> */
    public function availableGateways(): array
    {
        return array_values(array_filter([
            $this->paypal->isConfigured() ? 'paypal' : null,
            $this->paynow->isConfigured() ? 'paynow' : null,
        ]));
    }

    /** Returns the URL to send the payer to. */
    public function start(Payment $payment): string
    {
        if (! in_array($payment->gateway, $this->availableGateways(), true)) {
            throw ValidationException::withMessages(['gateway' => 'That payment method is not available.']);
        }

        try {
            return $payment->gateway === 'paypal'
                ? $this->paypal->start(
                    $payment,
                    route('billing.paypal.return', $payment),
                    route('billing.paypal.cancel', $payment),
                )
                : $this->paynow->start(
                    $payment,
                    route('billing.paynow.return', $payment),
                    route('billing.paynow.result', $payment),
                    $payment->user->email,
                );
        } catch (GatewayException $e) {
            $this->payments->markFailed($payment, 'failed', $e->getMessage());

            throw ValidationException::withMessages(['gateway' => $e->getMessage()]);
        }
    }

    /**
     * Confirms a payment with its gateway. Returns the payment's status
     * afterwards: paid, pending, failed or cancelled.
     */
    public function confirm(Payment $payment): string
    {
        if ($payment->status === 'paid' || in_array($payment->status, ['failed', 'cancelled'], true)) {
            return $payment->status;
        }

        try {
            $result = match ($payment->gateway) {
                'paypal' => $this->paypal->capture($payment) ? 'paid' : 'failed',
                'paynow' => $this->paynow->check($payment),
                default => 'pending',
            };
        } catch (GatewayException $e) {
            return 'pending';
        }

        if ($result === 'paid') {
            $this->payments->markPaid($payment);
        } elseif ($result === 'failed') {
            $this->payments->markFailed($payment, 'failed', 'The payment was not completed.');
        }

        return $payment->refresh()->status;
    }
}
