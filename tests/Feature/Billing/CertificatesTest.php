<?php

namespace Tests\Feature\Billing;

use App\Domain\Certificates\CertificateIssuer;
use App\Models\Certificate;
use App\Models\Payment;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Typing\TypingTestCase;

class CertificatesTest extends TypingTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['keymaster.payments.paypal' => ['client_id' => 'client', 'secret' => 'secret', 'mode' => 'sandbox']]);
        Notification::fake();
    }

    /** Takes the 2-minute certificate test cleanly; returns the attempt id. */
    private function takeTest(User $user, array $mistakes = []): int
    {
        $session = $this->startTyping($user, ['type' => 'certificate']);
        $this->assertSame(120000, $session['rules']['timeLimitMs']);

        $this->submit($user, $session['id'], array_slice($this->typeLog($session['text'], $mistakes), 0, 640))->assertOk();

        return (int) TypingAttempt::query()->where('user_id', $user->id)->latest('id')->value('id');
    }

    private function fakePayPal(): void
    {
        $api = 'https://api-m.sandbox.paypal.com';
        Http::fake([
            $api.'/v1/oauth2/token' => Http::response(['access_token' => 't']),
            $api.'/v2/checkout/orders' => Http::response(['id' => 'CERT-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://paypal.test/approve']]], 201),
            $api.'/v2/checkout/orders/CERT-1/capture' => Http::response([
                'status' => 'COMPLETED',
                'purchase_units' => [['payments' => ['captures' => [['status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '3.00']]]]]],
            ], 201),
        ]);
    }

    public function test_a_qualifying_test_can_be_bought_as_a_verifiable_certificate()
    {
        $this->fakePayPal();
        $user = User::factory()->create(['name' => 'Tariro Ncube']);
        $attemptId = $this->takeTest($user);

        $this->actingAs($user)->get(route('certificates'))
            ->assertInertia(fn ($page) => $page->component('certificates/index')
                ->has('eligible', 1)
                ->where('eligible.0.id', $attemptId)
                ->where('priceCents', 300));

        $this->actingAs($user)->post(route('certificates.checkout'), ['attempt_id' => $attemptId, 'gateway' => 'paypal'])
            ->assertRedirect('https://paypal.test/approve');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('certificate', $payment->purpose);
        $this->assertSame(300, $payment->amount_cents);

        $this->get(route('billing.paypal.return', ['payment' => $payment, 'token' => 'CERT-1']))->assertRedirect(route('certificates'));

        $certificate = Certificate::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Tariro Ncube', $certificate->name);
        $this->assertSame(CertificateIssuer::DURATION_SECONDS, $certificate->duration_seconds);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{10}$/', $certificate->code);

        // Public verification, no login needed.
        $this->app['auth']->guard('web')->logout();
        $this->get(route('certificates.verify', $certificate->code))
            ->assertInertia(fn ($page) => $page->component('public/certificate')
                ->where('certificate.name', 'Tariro Ncube')
                ->where('certificate.valid', true));

        // The same result cannot be certified twice.
        $this->actingAs($user)->post(route('certificates.checkout'), ['attempt_id' => $attemptId, 'gateway' => 'paypal'])
            ->assertSessionHasErrors('attempt');
    }

    public function test_ordinary_tests_low_accuracy_and_other_peoples_results_cannot_be_certified()
    {
        $this->fakePayPal();
        $user = User::factory()->create();

        $session = $this->startTyping($user, ['type' => 'test', 'duration' => 60]);
        $this->submit($user, $session['id'], array_slice($this->typeLog($session['text']), 0, 320))->assertOk();
        $ordinary = (int) TypingAttempt::query()->latest('id')->value('id');

        $sloppy = $this->takeTest($user, range(0, 640, 4));
        $someoneElse = $this->takeTest(User::factory()->create());

        foreach ([$ordinary, $sloppy, $someoneElse] as $attemptId) {
            $this->actingAs($user)->post(route('certificates.checkout'), ['attempt_id' => $attemptId, 'gateway' => 'paypal'])
                ->assertSessionHasErrors('attempt');
        }

        $this->assertSame(0, Payment::query()->count());
    }

    public function test_results_must_be_claimed_within_seven_days()
    {
        $this->fakePayPal();
        $user = User::factory()->create();
        $attemptId = $this->takeTest($user);

        $this->travel(CertificateIssuer::CLAIM_DAYS + 1)->days();

        $this->actingAs($user)->post(route('certificates.checkout'), ['attempt_id' => $attemptId, 'gateway' => 'paypal'])
            ->assertSessionHasErrors('attempt');
    }

    public function test_unknown_codes_are_not_found()
    {
        $this->get('/verify/ABCDEFGHJK')->assertNotFound();
    }
}
