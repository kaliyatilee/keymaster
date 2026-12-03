<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Entitlements;
use App\Domain\Billing\Notifications\PaymentReceived;
use App\Enums\RoleName;
use App\Models\Payment;
use App\Models\PlanPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PayPalPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api-m.sandbox.paypal.com';

    protected function setUp(): void
    {
        parent::setUp();

        config(['keymaster.payments.paypal' => ['client_id' => 'client', 'secret' => 'secret', 'mode' => 'sandbox']]);
        Notification::fake();
    }

    private function tutorPrice(int $months = 3): PlanPrice
    {
        return PlanPrice::query()
            ->whereHas('plan', fn ($q) => $q->where('key', 'tutor'))
            ->where('period_months', $months)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $capture
     */
    private function fakePayPal(string $amount = '13.50', array $capture = []): void
    {
        Http::fake([
            self::API.'/v1/oauth2/token' => Http::response(['access_token' => 'token-123', 'expires_in' => 32400]),
            self::API.'/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-1',
                'status' => 'PAYER_ACTION_REQUIRED',
                'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1']],
            ], 201),
            self::API.'/v2/checkout/orders/ORDER-1/capture' => Http::response([
                'id' => 'ORDER-1',
                'status' => 'COMPLETED',
                'purchase_units' => [[
                    'reference_id' => Payment::query()->value('uuid'),
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-1',
                        'status' => 'COMPLETED',
                        'amount' => ['currency_code' => 'USD', 'value' => $amount],
                        ...$capture,
                    ]]],
                ]],
            ], 201),
        ]);
    }

    public function test_a_teacher_pays_with_paypal_and_gets_the_plan()
    {
        $this->fakePayPal();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        $this->actingAs($teacher)->get(route('billing'))
            ->assertInertia(fn ($page) => $page->component('billing/index')
                ->where('gateways', ['paypal'])
                ->where('individual.current.plan', 'free'));

        $this->actingAs($teacher)
            ->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paypal'])
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame(1350, $payment->amount_cents);
        $this->assertSame('ORDER-1', $payment->gateway_reference);

        Http::assertSent(fn (Request $r) => $r->url() === self::API.'/v2/checkout/orders'
            && $r['purchase_units'][0]['amount']['value'] === '13.50'
            && $r['purchase_units'][0]['custom_id'] === $payment->uuid);

        $this->get(route('billing.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']))->assertRedirect(route('billing'));

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->applied_at);

        $limits = app(Entitlements::class)->forUser($teacher);
        $this->assertSame('tutor', $limits->plan->key);
        $this->assertTrue($limits->subscription->ends_at->between(now()->addMonths(3)->subMinute(), now()->addMonths(3)->addMinute()));
        Notification::assertSentTo($teacher, PaymentReceived::class);
    }

    public function test_returning_twice_applies_the_payment_once()
    {
        $this->fakePayPal('5.00');
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice(1)->id, 'gateway' => 'paypal']);
        $payment = Payment::query()->firstOrFail();

        $this->get(route('billing.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']));
        $this->get(route('billing.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']));

        $subscription = app(Entitlements::class)->forUser($teacher)->subscription;
        $this->assertTrue($subscription->ends_at->lt(now()->addMonths(1)->addDay()));
        Notification::assertSentToTimes($teacher, PaymentReceived::class, 1);
    }

    public function test_a_mismatched_amount_is_not_accepted()
    {
        $this->fakePayPal('0.01');
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paypal']);
        $payment = Payment::query()->firstOrFail();

        $this->get(route('billing.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']));

        $this->assertSame('failed', $payment->refresh()->status);
        $this->assertSame('free', app(Entitlements::class)->forUser($teacher)->plan->key);
    }

    public function test_cancelling_at_paypal_charges_nothing()
    {
        $this->fakePayPal();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paypal']);
        $payment = Payment::query()->firstOrFail();

        $this->get(route('billing.paypal.cancel', $payment))->assertRedirect(route('billing'));

        $this->assertSame('cancelled', $payment->refresh()->status);
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/capture'));
    }

    public function test_a_wrong_order_token_is_rejected()
    {
        $this->fakePayPal();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paypal']);

        $this->get(route('billing.paypal.return', ['payment' => Payment::query()->firstOrFail(), 'token' => 'SOMEONE-ELSE']))->assertNotFound();
    }

    public function test_school_plans_are_for_school_administrators_and_unconfigured_gateways_are_refused()
    {
        $this->fakePayPal();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $schoolPrice = PlanPrice::query()->whereHas('plan', fn ($q) => $q->where('key', 'school_standard'))->firstOrFail();

        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $schoolPrice->id, 'gateway' => 'paypal'])
            ->assertSessionHasErrors('plan_price_id');
        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paynow'])
            ->assertSessionHasErrors('gateway');

        $this->actingAs(User::factory()->create())->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paypal'])
            ->assertForbidden();
    }

    public function test_receipts_are_private()
    {
        $this->fakePayPal();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $this->actingAs($teacher)->post(route('billing.checkout'), ['plan_price_id' => $this->tutorPrice()->id, 'gateway' => 'paypal']);
        $payment = Payment::query()->firstOrFail();
        $this->get(route('billing.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']));

        $this->actingAs($teacher)->get(route('billing.receipt', $payment))
            ->assertInertia(fn ($page) => $page->component('billing/receipt')->where('payment.status', 'paid'));
        $this->actingAs(User::factory()->create())->get(route('billing.receipt', $payment))->assertNotFound();
    }
}
