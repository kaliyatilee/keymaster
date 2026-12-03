<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Seeder;

/**
 * Plans and prices (USD cents). Prices are starting values: change them
 * here and re-run `php artisan db:seed --class=ReferenceDataSeeder`.
 * Existing subscriptions keep what was paid; new prices apply to new
 * payments only.
 *
 * Limits: null = unlimited.
 */
class PlanSeeder extends Seeder
{
    private const PLANS = [
        [
            'key' => Plan::FREE_INDIVIDUAL,
            'name' => 'Free',
            'audience' => 'individual',
            'description' => 'One class of up to 5 students who join with a code.',
            'is_free' => true,
            'limits' => ['max_classes' => 1, 'max_students_per_class' => 5, 'max_students_total' => null, 'max_teachers' => 1, 'managed_accounts' => false, 'ad_free' => false],
            'prices' => [],
        ],
        [
            'key' => 'tutor',
            'name' => 'Tutor',
            'audience' => 'individual',
            'description' => 'For tutors and independent teachers: more classes, student logins and no ads.',
            'is_free' => false,
            'limits' => ['max_classes' => 10, 'max_students_per_class' => 40, 'max_students_total' => null, 'max_teachers' => 1, 'managed_accounts' => true, 'ad_free' => true],
            'prices' => [1 => 500, 3 => 1350, 12 => 4800],
        ],
        [
            'key' => Plan::FREE_SCHOOL,
            'name' => 'School Free',
            'audience' => 'school',
            'description' => 'Try TypingLeague with 2 teachers and 30 students.',
            'is_free' => true,
            'limits' => ['max_classes' => null, 'max_students_per_class' => 30, 'max_students_total' => 30, 'max_teachers' => 2, 'managed_accounts' => true, 'ad_free' => true],
            'prices' => [],
        ],
        [
            'key' => 'school_standard',
            'name' => 'School Standard',
            'audience' => 'school',
            'description' => 'Up to 10 teachers and 300 students.',
            'is_free' => false,
            'limits' => ['max_classes' => null, 'max_students_per_class' => 60, 'max_students_total' => 300, 'max_teachers' => 10, 'managed_accounts' => true, 'ad_free' => true],
            'prices' => [1 => 3000, 3 => 8100, 12 => 30000],
        ],
        [
            'key' => 'school_plus',
            'name' => 'School Plus',
            'audience' => 'school',
            'description' => 'Up to 50 teachers and 1,500 students.',
            'is_free' => false,
            'limits' => ['max_classes' => null, 'max_students_per_class' => 80, 'max_students_total' => 1500, 'max_teachers' => 50, 'managed_accounts' => true, 'ad_free' => true],
            'prices' => [1 => 9000, 3 => 24300, 12 => 90000],
        ],
    ];

    public function run(): void
    {
        foreach (self::PLANS as $order => $definition) {
            $plan = Plan::query()->updateOrCreate(['key' => $definition['key']], [
                'name' => $definition['name'],
                'audience' => $definition['audience'],
                'description' => $definition['description'],
                'is_free' => $definition['is_free'],
                'limits' => $definition['limits'],
                'is_active' => true,
                'sort_order' => $order + 1,
            ]);

            foreach ($definition['prices'] as $months => $cents) {
                PlanPrice::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'period_months' => $months, 'currency' => 'USD'],
                    ['amount_cents' => $cents, 'is_active' => true],
                );
            }
        }
    }
}
