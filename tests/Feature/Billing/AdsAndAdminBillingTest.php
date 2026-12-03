<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Entitlements;
use App\Domain\Billing\SubscriptionManager;
use App\Enums\RoleName;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdsAndAdminBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ads_are_offered_only_to_signed_in_adults_without_a_paid_plan()
    {
        config(['keymaster.ads' => ['enabled' => true, 'client_id' => 'ca-pub-123', 'slot_id' => '456']]);

        $adult = User::factory()->create();
        $minor = User::factory()->minor(15)->create();
        $managed = User::factory()->schoolManaged()->create();
        $paid = User::factory()->withRole(RoleName::Teacher)->create();
        app(SubscriptionManager::class)->extend(Plan::query()->where('key', 'tutor')->firstOrFail(), 1, $paid);

        $this->get(route('home'))->assertInertia(fn ($page) => $page->where('ads', null));
        $this->actingAs($adult)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('ads', ['clientId' => 'ca-pub-123', 'slotId' => '456']));

        foreach ([$minor, $managed, $paid] as $user) {
            $this->actingAs($user)->get(route($user->homeRouteName()))->assertInertia(fn ($page) => $page->where('ads', null));
        }

        config(['keymaster.ads.enabled' => false]);
        $this->actingAs($adult)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('ads', null));
    }

    public function test_an_admin_records_a_bank_transfer_for_a_school()
    {
        Notification::fake();
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $owner = User::factory()->withRole(RoleName::Teacher)->create();
        $school = new School;
        $school->forceFill(['name' => 'Mbare Primary', 'owner_id' => $owner->id])->save();
        $price = PlanPrice::query()->whereHas('plan', fn ($q) => $q->where('key', 'school_plus'))->where('period_months', 3)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.billing'))->assertInertia(fn ($page) => $page->component('admin/billing'));

        $this->actingAs($admin)->post(route('admin.billing.record'), [
            'plan_price_id' => $price->id,
            'school_id' => $school->id,
            'method' => 'bank_transfer',
            'reference' => 'CBZ-778899',
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('manual', $payment->gateway);
        $this->assertSame('paid', $payment->status);
        $this->assertSame($admin->id, $payment->recorded_by);
        $this->assertSame('school_plus', app(Entitlements::class)->forSchool($school)->plan->key);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.paid', 'auditable_id' => $payment->id]);
    }

    public function test_only_admins_reach_admin_billing()
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        $this->actingAs($teacher)->get(route('admin.billing'))->assertForbidden();
        $this->actingAs($teacher)->post(route('admin.billing.record'), [])->assertForbidden();
    }

    public function test_the_pricing_page_is_public()
    {
        $this->get(route('pages.pricing'))
            ->assertInertia(fn ($page) => $page->component('public/pricing')
                ->has('individualPlans', 2)
                ->has('schoolPlans', 3)
                ->where('certificatePriceCents', 300));
    }
}
