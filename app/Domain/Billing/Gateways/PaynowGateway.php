<?php

namespace App\Domain\Billing\Gateways;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/**
 * Paynow Zimbabwe (EcoCash, OneMoney, cards) using its web checkout:
 *
 *  1. POST the transaction to /interface/initiatetransaction. Every message
 *     carries a hash: SHA512 (uppercase hex) of all values except "hash",
 *     in order, followed by the integration key.
 *  2. Send the payer to the returned browser URL.
 *  3. Paynow POSTs status updates to our result URL; the payer returns to
 *     our return URL. In both cases we ask the poll URL for the real
 *     status rather than trusting what was posted.
 */
class PaynowGateway
{
    public const INITIATE_URL = 'https://www.paynow.co.zw/interface/initiatetransaction';

    /** Statuses that mean the customer has paid. */
    public const PAID_STATUSES = ['paid', 'awaiting delivery', 'delivered'];

    public const FAILED_STATUSES = ['cancelled', 'failed', 'disputed', 'refunded'];

    public function isConfigured(): bool
    {
        return filled(config('keymaster.payments.paynow.integration_id')) && filled(config('keymaster.payments.paynow.integration_key'));
    }

    public function start(Payment $payment, string $returnUrl, string $resultUrl, ?string $email): string
    {
        $fields = [
            'resulturl' => $resultUrl,
            'returnurl' => $returnUrl,
            'reference' => $payment->uuid,
            'amount' => $payment->amountDecimal(),
            'id' => (string) config('keymaster.payments.paynow.integration_id'),
            'additionalinfo' => mb_substr($payment->description, 0, 200),
            'authemail' => (string) $email,
            'status' => 'Message',
        ];
        $fields['hash'] = self::hash($fields, $this->key());

        $response = Http::asForm()->timeout(20)->post(self::INITIATE_URL, $fields);
        $data = $this->parse($response->body());

        if ($response->failed() || strtolower($data['status'] ?? '') !== 'ok') {
            report(new GatewayException('Paynow initiate failed: '.mb_substr($response->body(), 0, 500)));

            throw new GatewayException('We could not start the Paynow payment. Please try again.');
        }

        if (! self::verify($data, $this->key()) || ! isset($data['browserurl'], $data['pollurl'])) {
            throw new GatewayException('Paynow sent a response we could not verify.');
        }

        $payment->forceFill([
            'poll_url' => $data['pollurl'],
            'gateway_reference' => $data['paynowreference'] ?? null,
        ])->save();

        return $data['browserurl'];
    }

    /**
     * Asks Paynow for the current status. Returns 'paid', 'failed' or
     * 'pending'. A paid status counts only if the reference and amount
     * match this payment.
     */
    public function check(Payment $payment): string
    {
        if ($payment->poll_url === null) {
            return 'pending';
        }

        $response = Http::asForm()->timeout(20)->post($payment->poll_url);
        $data = $this->parse($response->body());

        if ($response->failed() || ! self::verify($data, $this->key())) {
            report(new GatewayException('Paynow poll failed or hash mismatch for payment '.$payment->uuid));

            return 'pending';
        }

        $status = strtolower($data['status'] ?? '');

        if (in_array($status, self::PAID_STATUSES, true)) {
            $matches = ($data['reference'] ?? null) === $payment->uuid
                && isset($data['amount'])
                && (int) round(((float) $data['amount']) * 100) === $payment->amount_cents;

            if (! $matches) {
                report(new GatewayException('Paynow paid status did not match payment '.$payment->uuid));

                return 'pending';
            }

            return 'paid';
        }

        return in_array($status, self::FAILED_STATUSES, true) ? 'failed' : 'pending';
    }

    /**
     * Checks a status update Paynow posted to our result URL.
     *
     * @param  array<string, mixed>  $posted
     */
    public function isAuthentic(array $posted): bool
    {
        $values = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $posted);

        return self::verify($values, $this->key());
    }

    /**
     * @param  array<string, string>  $values
     */
    public static function hash(array $values, string $key): string
    {
        $string = '';

        foreach ($values as $name => $value) {
            if (strtolower((string) $name) !== 'hash') {
                $string .= $value;
            }
        }

        return strtoupper(hash('sha512', $string.$key));
    }

    /**
     * @param  array<string, string>  $values
     */
    public static function verify(array $values, string $key): bool
    {
        return isset($values['hash']) && hash_equals(self::hash($values, $key), strtoupper($values['hash']));
    }

    /**
     * Paynow answers with a URL-encoded string; order matters for the hash.
     *
     * @return array<string, string>
     */
    private function parse(string $body): array
    {
        $data = [];

        foreach (explode('&', trim($body)) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $data[strtolower(urldecode($name))] = urldecode($value);
        }

        return $data;
    }

    private function key(): string
    {
        return (string) config('keymaster.payments.paynow.integration_key');
    }
}
