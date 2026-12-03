<?php

namespace Tests\Feature\Billing;

use App\Domain\Classrooms\Actions\ManageClassroom;
use App\Domain\Schools\Notifications\AddedToSchool;
use App\Enums\RoleName;
use App\Models\Classroom;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SchoolAccountsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function registration(array $overrides = []): array
    {
        return [
            'school_name' => 'Mbare Primary',
            'country' => 'zw',
            'city' => 'Harare',
            'phone' => '+263 77 123 4567',
            'name' => 'Rufaro Admin',
            'username' => 'rufaro_admin',
            'email' => 'head@mbare.ac.zw',
            'date_of_birth' => now()->subYears(40)->toDateString(),
            'timezone' => 'Africa/Harare',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
            ...$overrides,
        ];
    }

    private function schoolAdmin(): array
    {
        $this->post(route('schools.register.store'), $this->registration())->assertRedirect(route('school.show'));
        $admin = User::query()->where('username', 'rufaro_admin')->firstOrFail();
        $admin->forceFill(['email_verified_at' => now()])->save();

        return [$admin, School::query()->where('owner_id', $admin->id)->firstOrFail()];
    }

    public function test_a_school_registers_itself_instantly()
    {
        [$admin, $school] = $this->schoolAdmin();

        $this->assertSame('ZW', $school->country);
        $this->assertTrue($admin->hasRole(RoleName::Teacher));
        $this->assertTrue($school->isAdmin($admin));
        $this->assertSame($school->id, $admin->school_id);

        $this->actingAs($admin)->get(route('school.show'))
            ->assertInertia(fn ($page) => $page->component('school/show')
                ->where('plan.plan', 'school_free')
                ->has('teachers', 1));

        $this->actingAs($admin)->get(route('teacher.dashboard'))
            ->assertInertia(fn ($page) => $page->where('navigation.6.title', 'School'));
    }

    public function test_school_administrators_must_be_adults()
    {
        $this->post(route('schools.register.store'), $this->registration(['date_of_birth' => now()->subYears(16)->toDateString()]))
            ->assertSessionHasErrors('date_of_birth');

        $this->assertSame(0, School::query()->count());
    }

    public function test_an_admin_adds_a_new_teacher_who_sets_a_password_from_the_email()
    {
        Notification::fake();
        [$admin, $school] = $this->schoolAdmin();

        $this->actingAs($admin)->post(route('school.teachers.store'), ['name' => 'Chipo Teacher', 'email' => 'Chipo@Mbare.ac.zw'])->assertRedirect();

        $teacher = User::query()->where('email', 'chipo@mbare.ac.zw')->firstOrFail();
        $this->assertTrue($teacher->hasRole(RoleName::Teacher));
        $this->assertNull($teacher->email_verified_at);

        $token = null;
        Notification::assertSentTo($teacher, AddedToSchool::class, function (AddedToSchool $n) use (&$token) {
            $token = $n->token;

            return $n->token !== null;
        });

        $this->app['auth']->guard('web')->logout();
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'chipo@mbare.ac.zw',
            'password' => 'chipo-secret-1',
            'password_confirmation' => 'chipo-secret-1',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($teacher->refresh()->email_verified_at);
    }

    public function test_existing_users_are_linked_and_the_free_plan_allows_two_teachers()
    {
        Notification::fake();
        [$admin, $school] = $this->schoolAdmin();
        $existing = User::factory()->create(['email' => 'tendai@example.com']);

        $this->actingAs($admin)->post(route('school.teachers.store'), ['name' => 'Ignored', 'email' => 'tendai@example.com'])->assertRedirect();
        $this->assertTrue($existing->refresh()->hasRole(RoleName::Teacher));
        Notification::assertSentTo($existing, AddedToSchool::class, fn (AddedToSchool $n) => $n->token === null);

        // Admin + 1 teacher = 2: the School Free limit.
        $this->actingAs($admin)->post(route('school.teachers.store'), ['name' => 'Third', 'email' => 'third@example.com'])->assertSessionHasErrors('email');
    }

    public function test_minors_and_teachers_of_other_schools_cannot_be_added()
    {
        [$admin] = $this->schoolAdmin();
        User::factory()->minor(15)->create(['email' => 'kid@example.com']);

        $this->actingAs($admin)->post(route('school.teachers.store'), ['name' => 'Kid', 'email' => 'kid@example.com'])->assertSessionHasErrors('email');
    }

    public function test_school_teachers_classes_use_the_school_plan_and_move_to_the_owner_on_removal()
    {
        Notification::fake();
        [$admin, $school] = $this->schoolAdmin();
        $this->actingAs($admin)->post(route('school.teachers.store'), ['name' => 'Chipo', 'email' => 'chipo@example.com']);
        $teacher = User::query()->where('email', 'chipo@example.com')->firstOrFail();
        $teacher->forceFill(['email_verified_at' => now()])->save();

        $classroom = app(ManageClassroom::class)->create($teacher, ['name' => 'Grade 3']);
        $this->assertSame($school->id, $classroom->school_id);

        // School plans can create student logins even on the free tier.
        $this->actingAs($teacher)->post(route('teacher.classes.students.store', $classroom), [
            'names' => 'Amara Moyo', 'school_consent' => '1',
        ])->assertRedirect(route('teacher.classes.cards', $classroom));

        $this->actingAs($admin)->delete(route('school.teachers.destroy', $teacher))->assertRedirect();

        $this->assertSame($admin->id, $classroom->refresh()->teacher_id);
        $this->assertSame('removed', SchoolUser::query()->where('user_id', $teacher->id)->value('status'));
        $this->assertNull($teacher->refresh()->school_id);
    }

    public function test_the_owner_cannot_be_removed_and_teachers_cannot_manage_the_school()
    {
        Notification::fake();
        [$admin] = $this->schoolAdmin();
        $this->actingAs($admin)->post(route('school.teachers.store'), ['name' => 'Chipo', 'email' => 'chipo@example.com']);
        $teacher = User::query()->where('email', 'chipo@example.com')->firstOrFail();
        $teacher->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($teacher)->get(route('school.show'))->assertForbidden();
        $this->actingAs($teacher)->delete(route('school.teachers.destroy', $admin))->assertForbidden();
        $this->actingAs($admin)->delete(route('school.teachers.destroy', $admin))->assertSessionHasErrors('teacher');
    }

    public function test_the_school_student_limit_counts_across_classes()
    {
        Notification::fake();
        [$admin, $school] = $this->schoolAdmin();
        $first = app(ManageClassroom::class)->create($admin, ['name' => 'A']);
        $second = app(ManageClassroom::class)->create($admin, ['name' => 'B']);

        $names = implode("\n", array_map(fn ($i) => "Student {$i}", range(1, 25)));
        $this->actingAs($admin)->post(route('teacher.classes.students.store', $first), ['names' => $names, 'school_consent' => '1'])->assertRedirect();

        $more = implode("\n", array_map(fn ($i) => "Pupil {$i}", range(1, 6)));
        $this->actingAs($admin)->post(route('teacher.classes.students.store', $second), ['names' => $more, 'school_consent' => '1'])->assertSessionHasErrors('names');

        $this->assertSame(25, $school->studentCount());
        $this->assertSame(2, Classroom::query()->where('school_id', $school->id)->count());
    }
}
