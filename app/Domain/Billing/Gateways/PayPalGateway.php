<?php

namespace App\Domain\Billing\Gateways;

use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * PayPal Checkout with the Orders v2 API: create an order (intent CAPTURE),
 * send the payer to PayPal to approve it, then capture it when they come
 * back. Money moves only on capture, so an abandoned approval costs
 * nothing. The captured amount and currency are checked against ours.
 */
class PayPalGateway
{
    public function isConfigured(): bool
    {
        return filled(config('keymaster.payments.paypal.client_id')) && filled(config('keymaster.payments.paypal.secret'));
    }

    /** Creates the order and returns the URL where the payer approves it. */
    public function start(Payment $payment, string $returnUrl, string $cancelUrl): string
    {
        $response = $this->api()->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $payment->uuid,
                'custom_id' => $payment->uuid,
                'description' => mb_substr($payment->description, 0, 127),
                'amount' => ['currency_code' => $payment->currency, 'value' => $payment->amountDecimal()],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'brand_name' => mb_substr((string) config('app.name'), 0, 127),
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ]]],
        ]);

        $this->ensure($response, 'create the PayPal order');

        $orderId = (string) $response->json('id');
        $approve = collect((array) $response->json('links'))
            ->first(fn ($link) => is_array($link) && in_array($link['rel'] ?? null, ['payer-action', 'approve'], true));

        if ($orderId === '' || ! is_array($approve) || ! is_string($approve['href'] ?? null)) {
            throw new GatewayException('PayPal did not return an approval link.');
        }

        $payment->forceFill(['gateway_reference' => $orderId])->save();

        return $approve['href'];
    }

    /**
     * Captures an approved order. Returns true when the money was taken
     * for exactly this payment's amount.
     */
    public function capture(Payment $payment): bool
    {
        $orderId = (string) $payment->gateway_reference;
        $response = $this->api()->withHeaders(['PayPal-Request-Id' => 'capture-'.$payment->uuid])
            ->withBody('{}', 'application/json')
            ->post("/v2/checkout/orders/{$orderId}/capture");

        // Already captured (e.g. a double click): read the order instead.
        if ($response->status() === 422 && str_contains($response->body(), 'ORDER_ALREADY_CAPTURED')) {
            $response = $this->api()->get("/v2/checkout/orders/{$orderId}");
        }

        $this->ensure($response, 'capture the PayPal payment');

        $capture = $response->json('purchase_units.0.payments.captures.0');

        return $response->json('status') === 'COMPLETED'
            && is_array($capture)
            && ($capture['status'] ?? null) === 'COMPLETED'
            && ($capture['amount']['value'] ?? null) === $payment->amountDecimal()
            && ($capture['amount']['currency_code'] ?? null) === $payment->currency
            && ($response->json('purchase_units.0.reference_id') ?? $payment->uuid) === $payment->uuid;
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withToken($this->token())
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function token(): string
    {
        return Cache::remember('paypal:token:'.config('keymaster.payments.paypal.mode'), now()->addMinutes(30), function () {
            $response = Http::baseUrl($this->baseUrl())
                ->asForm()
                ->withBasicAuth((string) config('keymaster.payments.paypal.client_id'), (string) config('keymaster.payments.paypal.secret'))
                ->timeout(20)
                ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            $this->ensure($response, 'sign in to PayPal');

            return (string) $response->json('access_token');
        });
    }

    private function baseUrl(): string
    {
        return config('keymaster.payments.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function ensure(Response $response, string $action): void
    {
        if ($response->failed()) {
            report(new GatewayException("PayPal: could not {$action} ({$response->status()}): ".mb_substr($response->body(), 0, 500)));

            throw new GatewayException("We could not {$action}. Please try again.");
        }
    }
}
