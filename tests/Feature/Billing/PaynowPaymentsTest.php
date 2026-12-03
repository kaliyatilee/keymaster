<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Entitlements;
use App\Domain\Billing\Gateways\PaynowGateway;
use App\Enums\RoleName;
use App\Models\Payment;
use App\Models\PlanPrice;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaynowPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'integration-key-123';

    private const POLL = 'https://www.paynow.co.zw/Interface/CheckPayment/?guid=abc';

    protected function setUp(): void
    {
        parent::setUp();

        config(['keymaster.payments.paynow' => ['integration_id' => '9999', 'integration_key' => self::KEY]]);
        Notification::fake();
    }

    /**
     * Paynow-style URL-encoded body with a valid hash.
     *
     * @param  array<string, string>  $fields
     */
    private function signed(array $fields): string
    {
        $fields['hash'] = PaynowGateway::hash($fields, self::KEY);

        return http_build_query($fields);
    }

    private string $pollStatus = 'Paid';

    private ?string $pollAmount = null;

    /**
     * Fakes Paynow once per test; change $pollStatus / $pollAmount to change
     * what the poll URL answers (Http::fake stubs cannot be replaced).
     */
    private function fakePaynow(string $pollStatus = 'Paid', ?string $amount = null): void
    {
        $this->pollStatus = $pollStatus;
        $this->pollAmount = $amount;

        Http::fake(function (Request $request) {
            if ($request->url() === PaynowGateway::INITIATE_URL) {
                return Http::response($this->signed([
                    'status' => 'Ok',
                    'browserurl' => 'https://www.paynow.co.zw/Payment/ConfirmPayment/123',
                    'pollurl' => self::POLL,
                    'paynowreference' => '123',
                ]));
            }

            $payment = Payment::query()->firstOrFail();

            return Http::response($this->signed([
                'reference' => $payment->uuid,
                'paynowreference' => '123',
                'amount' => $this->pollAmount ?? $payment->amountDecimal(),
                'status' => $this->pollStatus,
                'pollurl' => self::POLL,
            ]));
        });
    }

    /** @return array{User, School} */
    private function schoolAdmin(): array
    {
        $admin = User::factory()->withRole(RoleName::Teacher)->create();
        $school = new School;
        $school->forceFill(['name' => 'Mbare Primary', 'owner_id' => $admin->id])->save();
        (new SchoolUser)->forceFill(['school_id' => $school->id, 'user_id' => $admin->id, 'role' => 'admin'])->save();

        return [$admin, $school];
    }

    private function schoolPrice(): PlanPrice
    {
        return PlanPrice::query()->whereHas('plan', fn ($q) => $q->where('key', 'school_standard'))->where('period_months', 12)->firstOrFail();
    }

    public function test_hashes_follow_paynows_rule()
    {
        $hash = PaynowGateway::hash(['id' => '1201', 'reference' => 'TEST REF', 'amount' => '99.99', 'hash' => 'ignored'], 'key');

        $this->assertSame(strtoupper(hash('sha512', '1201TEST REF99.99key')), $hash);
        $this->assertTrue(PaynowGateway::verify(['a' => 'x', 'hash' => strtolower(PaynowGateway::hash(['a' => 'x'], 'k'))], 'k'));
        $this->assertFalse(PaynowGateway::verify(['a' => 'y', 'hash' => PaynowGateway::hash(['a' => 'x'], 'k')], 'k'));
    }

    public function test_a_school_pays_for_a_year_with_paynow()
    {
        $this->fakePaynow();
        [$admin, $school] = $this->schoolAdmin();

        $this->actingAs($admin)
            ->post(route('billing.checkout'), ['plan_price_id' => $this->schoolPrice()->id, 'gateway' => 'paynow'])
            ->assertRedirect('https://www.paynow.co.zw/Payment/ConfirmPayment/123');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame($school->id, $payment->school_id);
        $this->assertSame(self::POLL, $payment->poll_url);

        Http::assertSent(function (Request $r) use ($payment) {
            if ($r->url() !== PaynowGateway::INITIATE_URL) {
                return false;
            }

            $data = $r->data();

            return $data['reference'] === $payment->uuid
                && $data['amount'] === '300.00'
                && $data['id'] === '9999'
                && $data['resulturl'] === route('billing.paynow.result', $payment)
                && PaynowGateway::verify(array_map('strval', $data), self::KEY);
        });

        $this->get(route('billing.paynow.return', $payment))->assertRedirect(route('billing'));

        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertSame('school_standard', app(Entitlements::class)->forSchool($school)->plan->key);
    }

    public function test_the_result_url_needs_a_valid_hash_and_then_checks_the_poll_url()
    {
        $this->fakePaynow();
        [$admin] = $this->schoolAdmin();
        $this->actingAs($admin)->post(route('billing.checkout'), ['plan_price_id' => $this->schoolPrice()->id, 'gateway' => 'paynow']);
        $payment = Payment::query()->firstOrFail();
        $this->app['auth']->guard('web')->logout();

        $fields = ['reference' => $payment->uuid, 'amount' => '300.00', 'paynowreference' => '123', 'pollurl' => self::POLL, 'status' => 'Paid'];

        $this->post(route('billing.paynow.result', $payment), [...$fields, 'hash' => 'FORGED'])->assertStatus(400);
        $this->assertSame('pending', $payment->refresh()->status);

        parse_str($this->signed($fields), $signed);
        $this->post(route('billing.paynow.result', $payment), $signed)->assertOk();

        $this->assertSame('paid', $payment->refresh()->status);
    }

    public function test_a_posted_paid_status_is_not_trusted_without_the_poll()
    {
        $this->fakePaynow('Sent');
        [$admin] = $this->schoolAdmin();
        $this->actingAs($admin)->post(route('billing.checkout'), ['plan_price_id' => $this->schoolPrice()->id, 'gateway' => 'paynow']);
        $payment = Payment::query()->firstOrFail();

        parse_str($this->signed(['reference' => $payment->uuid, 'amount' => '300.00', 'paynowreference' => '123', 'pollurl' => self::POLL, 'status' => 'Paid']), $signed);
        $this->post(route('billing.paynow.result', $payment), $signed)->assertOk();

        $this->assertSame('pending', $payment->refresh()->status);
        $this->actingAs($admin)->get(route('billing.paynow.return', $payment))->assertRedirect(route('billing').'?payment='.$payment->uuid);
    }

    public function test_cancelled_and_mismatched_payments_are_not_applied()
    {
        [$admin, $school] = $this->schoolAdmin();

        $this->fakePaynow('Cancelled');
        $this->actingAs($admin)->post(route('billing.checkout'), ['plan_price_id' => $this->schoolPrice()->id, 'gateway' => 'paynow']);
        $cancelled = Payment::query()->firstOrFail();
        $this->get(route('billing.paynow.return', $cancelled));
        $this->assertSame('failed', $cancelled->refresh()->status);

        Payment::query()->delete();
        $this->pollStatus = 'Paid';
        $this->pollAmount = '1.00';
        $this->actingAs($admin)->post(route('billing.checkout'), ['plan_price_id' => $this->schoolPrice()->id, 'gateway' => 'paynow']);
        $wrong = Payment::query()->firstOrFail();
        $this->get(route('billing.paynow.return', $wrong));
        $this->assertSame('pending', $wrong->refresh()->status);

        $this->assertSame('school_free', app(Entitlements::class)->forSchool($school)->plan->key);
    }

    public function test_the_status_endpoint_is_for_the_payer_only()
    {
        $this->fakePaynow();
        [$admin] = $this->schoolAdmin();
        $this->actingAs($admin)->post(route('billing.checkout'), ['plan_price_id' => $this->schoolPrice()->id, 'gateway' => 'paynow']);
        $payment = Payment::query()->firstOrFail();

        $this->actingAs(User::factory()->create())->postJson(route('billing.status', $payment))->assertNotFound();
        $this->actingAs($admin)->postJson(route('billing.status', $payment))->assertJson(['status' => 'paid']);
    }
}
