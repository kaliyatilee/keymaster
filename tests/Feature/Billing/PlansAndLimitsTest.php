<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Entitlements;
use App\Domain\Billing\Notifications\SubscriptionEnding;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Classrooms\Actions\ManageClassroom;
use App\Enums\RoleName;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlansAndLimitsTest extends TestCase
{
    use RefreshDatabase;

    private function plan(string $key): Plan
    {
        return Plan::query()->where('key', $key)->firstOrFail();
    }

    private function freeTeacher(): User
    {
        return User::factory()->withRole(RoleName::Teacher)->create();
    }

    public function test_plans_have_monthly_quarterly_and_yearly_prices()
    {
        foreach (['tutor', 'school_standard', 'school_plus'] as $key) {
            $this->assertSame([1, 3, 12], $this->plan($key)->prices()->orderBy('period_months')->pluck('period_months')->all());
        }

        $this->assertSame(0, $this->plan(Plan::FREE_INDIVIDUAL)->prices()->count());
    }

    public function test_the_free_plan_allows_one_class()
    {
        $teacher = $this->freeTeacher();

        $this->actingAs($teacher)->post(route('teacher.classes.store'), ['name' => 'First', 'timezone' => 'UTC'])->assertRedirect();
        $this->actingAs($teacher)->post(route('teacher.classes.store'), ['name' => 'Second', 'timezone' => 'UTC'])->assertSessionHasErrors('name');

        $this->assertSame(1, Classroom::query()->where('teacher_id', $teacher->id)->count());
    }

    public function test_a_free_class_holds_five_students()
    {
        $classroom = app(ManageClassroom::class)->create($this->freeTeacher(), ['name' => 'Small']);

        foreach (range(1, 5) as $i) {
            $this->actingAs(User::factory()->create())->post(route('classes.join'), ['code' => $classroom->join_code])->assertRedirect(route('classes.show', $classroom));
        }

        $sixth = User::factory()->create();
        $this->actingAs($sixth)->post(route('classes.join'), ['code' => $classroom->join_code])->assertSessionHasErrors('code');

        $this->assertSame(5, ClassMember::query()->where('class_id', $classroom->id)->count());
    }

    public function test_free_teachers_cannot_create_student_logins()
    {
        $classroom = app(ManageClassroom::class)->create($this->freeTeacher(), ['name' => 'Small']);

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.students.store', $classroom), ['names' => 'Amara Moyo', 'school_consent' => '1'])
            ->assertSessionHasErrors('names');
    }

    public function test_paying_lifts_the_limits_and_nothing_is_removed_when_it_ends()
    {
        $teacher = $this->freeTeacher();
        app(SubscriptionManager::class)->extend($this->plan('tutor'), 1, $teacher);

        $classes = app(ManageClassroom::class);
        $classes->create($teacher, ['name' => 'One']);
        $classes->create($teacher, ['name' => 'Two']);

        $this->travel(32)->days();
        app(SubscriptionManager::class)->expireFinished();

        $this->assertSame('free', app(Entitlements::class)->forUser($teacher)->plan->key);
        $this->assertSame(2, Classroom::query()->where('teacher_id', $teacher->id)->count());
        $this->actingAs($teacher)->post(route('teacher.classes.store'), ['name' => 'Three', 'timezone' => 'UTC'])->assertSessionHasErrors('name');
    }

    public function test_renewing_the_same_plan_adds_time_and_switching_starts_today()
    {
        $teacher = $this->freeTeacher();
        $manager = app(SubscriptionManager::class);

        $first = $manager->extend($this->plan('tutor'), 1, $teacher);
        $end = $first->ends_at;

        $renewed = $manager->extend($this->plan('tutor'), 3, $teacher);
        $this->assertSame($first->id, $renewed->id);
        $this->assertTrue($renewed->ends_at->eq($end->addMonthsNoOverflow(3)));

        $school = School::query()->create(['name' => 'X']);
        $schoolSub = $manager->extend($this->plan('school_standard'), 12, school: $school);
        $this->assertSame($school->id, $schoolSub->school_id);
        $this->assertNull($schoolSub->user_id);
    }

    public function test_reminders_go_out_once_seven_days_before_the_end()
    {
        Notification::fake();
        $teacher = $this->freeTeacher();
        app(SubscriptionManager::class)->extend($this->plan('tutor'), 1, $teacher);

        $this->assertSame(0, app(SubscriptionManager::class)->sendReminders());

        $this->travelTo(Subscription::query()->firstOrFail()->ends_at->subDays(6));
        $this->assertSame(1, app(SubscriptionManager::class)->sendReminders());
        $this->assertSame(0, app(SubscriptionManager::class)->sendReminders());

        Notification::assertSentToTimes($teacher, SubscriptionEnding::class, 1);
    }

    public function test_the_database_rejects_a_subscription_with_no_owner()
    {
        $this->expectException(QueryException::class);

        (new Subscription)->forceFill([
            'plan_id' => $this->plan('tutor')->id,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ])->save();
    }
}
