<?php

namespace Tests\Feature\Classroom;

use App\Domain\Classrooms\Actions\ManageClassroom;
use App\Enums\AccountType;
use App\Enums\RoleName;
use App\Models\User;

class StudentImportTest extends ClassroomTestCase
{
    public function test_the_import_page_is_for_the_classes_teacher()
    {
        $classroom = $this->classroom();

        $this->actingAs($classroom->teacher)->get(route('teacher.classes.upload', $classroom))
            ->assertInertia(fn ($page) => $page->component('teacher/classes/import')->where('managedAllowed', true)->where('maxRows', 200));

        $this->actingAs($this->teacher())->get(route('teacher.classes.upload', $classroom))->assertForbidden();
        $this->actingAs($this->teacher())->postJson(route('teacher.classes.upload.preview', $classroom), ['rows' => [['line' => 1, 'name' => 'X']]])->assertForbidden();
    }

    public function test_the_preview_flags_problems_without_creating_anything()
    {
        $classroom = $this->classroom();
        User::factory()->create(['username' => 'taken_name']);

        $response = $this->actingAs($classroom->teacher)->postJson(route('teacher.classes.upload.preview', $classroom), ['rows' => [
            ['line' => 2, 'name' => '  Amara   Moyo ', 'username' => null],
            ['line' => 3, 'name' => 'Amara Moyo', 'username' => ''],
            ['line' => 4, 'name' => '', 'username' => 'lonely'],
            ['line' => 5, 'name' => 'Tariro Ncube', 'username' => 'Taken_Name'],
            ['line' => 6, 'name' => 'Rudo Banda', 'username' => 'bad name!'],
            ['line' => 7, 'name' => 'Chipo', 'username' => 'chipo_6b'],
            ['line' => 8, 'name' => 'Chipo Two', 'username' => 'chipo_6b'],
        ]])->assertOk();

        $rows = collect($response->json('rows'))->keyBy('line');
        $this->assertSame(['ok', 'Amara Moyo'], [$rows[2]['status'], $rows[2]['name']]);
        $this->assertSame('warning', $rows[3]['status']);
        $this->assertSame('error', $rows[4]['status']);
        $this->assertStringContainsString('already taken', $rows[5]['message']);
        $this->assertStringContainsString('not allowed', $rows[6]['message']);
        $this->assertSame('ok', $rows[7]['status']);
        $this->assertStringContainsString('used twice', $rows[8]['message']);

        $response->assertJsonPath('summary.ok', 3)
            ->assertJsonPath('summary.errors', 4)
            ->assertJsonPath('summary.room', 40);

        $this->assertSame(0, $classroom->students()->count());
    }

    public function test_confirming_creates_logins_with_requested_usernames()
    {
        $classroom = $this->classroom();

        $this->actingAs($classroom->teacher)->post(route('teacher.classes.upload.store', $classroom), [
            'rows' => [
                ['line' => 2, 'name' => 'Amara Moyo', 'username' => 'amara_6b'],
                ['line' => 3, 'name' => 'Tariro Ncube', 'username' => null],
            ],
            'school_consent' => '1',
        ])->assertRedirect(route('teacher.classes.cards', $classroom));

        $cards = session('login_cards');
        $this->assertSame(['amara_6b'], [$cards[0]['username']]);
        $this->assertMatchesRegularExpression('/^tariro\d{4}$/', $cards[1]['username']);

        $amara = User::query()->where('username', 'amara_6b')->firstOrFail();
        $this->assertSame(AccountType::SchoolManaged, $amara->account_type);
        $this->assertTrue($amara->password_change_required);
        $this->assertTrue($amara->hasRole(RoleName::Student));
        $this->assertSame(2, $classroom->students()->count());
    }

    public function test_confirming_is_refused_with_errors_missing_consent_or_too_many_rows()
    {
        $classroom = $this->classroom();
        $store = route('teacher.classes.upload.store', $classroom);

        $this->actingAs($classroom->teacher)->post($store, ['rows' => [['line' => 1, 'name' => 'Amara']]])
            ->assertSessionHasErrors('school_consent');

        $this->actingAs($classroom->teacher)->post($store, ['rows' => [['line' => 1, 'name' => '']], 'school_consent' => '1'])
            ->assertSessionHasErrors('rows');

        $many = array_map(fn ($i) => ['line' => $i, 'name' => "Student {$i}"], range(1, 201));
        $this->actingAs($classroom->teacher)->post($store, ['rows' => $many, 'school_consent' => '1'])
            ->assertSessionHasErrors('rows');

        // The Tutor plan allows 40 per class.
        $fortyOne = array_map(fn ($i) => ['line' => $i, 'name' => "Student {$i}"], range(1, 41));
        $this->actingAs($classroom->teacher)->post($store, ['rows' => $fortyOne, 'school_consent' => '1'])
            ->assertSessionHasErrors('rows');

        $this->assertSame(0, $classroom->students()->count());
    }

    public function test_free_plan_teachers_cannot_import()
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $classroom = app(ManageClassroom::class)->create($teacher, ['name' => 'Free class']);

        $this->actingAs($teacher)->get(route('teacher.classes.upload', $classroom))
            ->assertInertia(fn ($page) => $page->where('managedAllowed', false));

        $this->actingAs($teacher)->post(route('teacher.classes.upload.store', $classroom), [
            'rows' => [['line' => 1, 'name' => 'Amara Moyo']],
            'school_consent' => '1',
        ])->assertSessionHasErrors('rows');
    }
}
