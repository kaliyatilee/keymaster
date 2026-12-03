<?php

namespace Tests\Feature\Classroom;

use App\Enums\AccountType;
use App\Models\User;

class ManagedStudentsTest extends ClassroomTestCase
{
    public function test_a_teacher_creates_managed_accounts_and_sees_the_cards_once()
    {
        $classroom = $this->classroom();

        $response = $this->actingAs($classroom->teacher)->post(route('teacher.classes.students.store', $classroom), [
            'names' => "Amara Moyo\n  Tariro   Ncube \n\nAmara Moyo",
            'school_consent' => '1',
        ]);

        $response->assertRedirect(route('teacher.classes.cards', $classroom));

        $cards = session('login_cards');
        $this->assertCount(2, $cards);
        $this->assertSame(['Amara Moyo', 'Tariro Ncube'], array_column($cards, 'name'));
        $this->assertMatchesRegularExpression('/^amara\d{4}$/', $cards[0]['username']);
        $this->assertMatchesRegularExpression('/^[a-z]+-\d{4}-[a-z]+$/', $cards[0]['password']);

        $user = User::query()->where('username', $cards[0]['username'])->firstOrFail();
        $this->assertSame(AccountType::SchoolManaged, $user->account_type);
        $this->assertNull($user->email);
        $this->assertTrue($user->password_change_required);
        $this->assertFalse($user->profile->show_on_leaderboards);
        $this->assertTrue($classroom->hasStudent($user));

        $this->actingAs($classroom->teacher)->get(route('teacher.classes.cards', $classroom))
            ->assertInertia(fn ($page) => $page->component('teacher/classes/login-cards')->has('cards', 2));

        // Shown only once.
        $this->actingAs($classroom->teacher)->get(route('teacher.classes.cards', $classroom))
            ->assertRedirect(route('teacher.classes.show', $classroom));
    }

    public function test_school_consent_must_be_confirmed()
    {
        $classroom = $this->classroom();

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.students.store', $classroom), ['names' => 'Amara Moyo'])
            ->assertSessionHasErrors('school_consent');

        $this->assertSame(0, $classroom->students()->count());
    }

    public function test_batches_are_limited()
    {
        $classroom = $this->classroom();
        $names = implode("\n", array_map(fn ($i) => "Student {$i}", range(1, 41)));

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.students.store', $classroom), ['names' => $names, 'school_consent' => '1'])
            ->assertSessionHasErrors('names');
    }

    public function test_managed_students_sign_in_with_their_card_and_must_choose_a_password()
    {
        $classroom = $this->classroom();
        $this->actingAs($classroom->teacher)->post(route('teacher.classes.students.store', $classroom), [
            'names' => 'Amara Moyo', 'school_consent' => '1',
        ]);
        $card = session('login_cards')[0];
        $this->app['auth']->guard('web')->logout();

        $this->post(route('login.store'), ['login' => $card['username'], 'password' => $card['password']]);
        $this->assertAuthenticated();

        $this->get(route('dashboard'))->assertRedirect(route('password.change'));
        $this->get(route('practice'))->assertRedirect(route('password.change'));
        $this->postJson(route('typing-sessions.store'), ['type' => 'practice', 'mode' => 'home_row'])->assertForbidden();
        $this->get(route('password.change'))->assertInertia(fn ($page) => $page->component('auth/change-password'));

        $this->put(route('password.change.update'), [
            'current_password' => 'wrong-password',
            'password' => 'my-own-secret-99',
            'password_confirmation' => 'my-own-secret-99',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('password.change.update'), [
            'current_password' => $card['password'],
            'password' => 'my-own-secret-99',
            'password_confirmation' => 'my-own-secret-99',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('username', $card['username'])->firstOrFail();
        $this->assertFalse($user->password_change_required);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('password.change'))->assertRedirect(route('dashboard'));
    }

    public function test_a_teacher_can_reset_a_managed_students_password()
    {
        $classroom = $this->classroom();
        $student = User::factory()->schoolManaged()->create();
        $this->enrol($classroom, $student);

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.students.reset-password', ['classroom' => $classroom, 'student' => $student]))
            ->assertRedirect(route('teacher.classes.cards', $classroom));

        $card = session('login_cards')[0];
        $this->assertSame($student->username, $card['username']);
        $this->assertTrue($student->refresh()->password_change_required);
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.password_reset', 'auditable_id' => $student->id]);
    }

    public function test_self_registered_students_and_other_classes_cannot_be_reset()
    {
        $classroom = $this->classroom();
        $own = $this->student();
        $this->enrol($classroom, $own);

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.students.reset-password', ['classroom' => $classroom, 'student' => $own]))
            ->assertSessionHasErrors('student');

        $elsewhere = User::factory()->schoolManaged()->create();
        $this->enrol($this->classroom(), $elsewhere);

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.students.reset-password', ['classroom' => $classroom, 'student' => $elsewhere]))
            ->assertNotFound();
    }

    public function test_managed_students_cannot_leave_their_class()
    {
        $classroom = $this->classroom();
        $student = User::factory()->schoolManaged()->create();
        $this->enrol($classroom, $student);

        $this->actingAs($student)->delete(route('classes.leave', $classroom))->assertSessionHasErrors('class');
        $this->assertTrue($classroom->hasStudent($student));
    }
}
