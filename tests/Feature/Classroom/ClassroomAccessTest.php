<?php

namespace Tests\Feature\Classroom;

use App\Domain\Classrooms\JoinCode;
use App\Models\ClassMember;
use App\Models\Classroom;

class ClassroomAccessTest extends ClassroomTestCase
{
    public function test_a_teacher_creates_a_class_with_a_readable_join_code()
    {
        $teacher = $this->teacher();

        $response = $this->actingAs($teacher)->post(route('teacher.classes.store'), [
            'name' => 'Year 7 Typing',
            'grade_level' => 'Year 7',
            'timezone' => 'Africa/Harare',
        ]);

        $classroom = Classroom::query()->where('name', 'Year 7 Typing')->firstOrFail();
        $response->assertRedirect(route('teacher.classes.show', $classroom));

        $this->assertSame($teacher->id, $classroom->teacher_id);
        $this->assertSame(JoinCode::LENGTH, strlen($classroom->join_code));
        $this->assertMatchesRegularExpression('/^['.JoinCode::ALPHABET.']+$/', $classroom->join_code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'class.created', 'auditable_id' => $classroom->id]);
    }

    public function test_students_cannot_create_classes()
    {
        $this->actingAs($this->student())
            ->post(route('teacher.classes.store'), ['name' => 'Mine', 'timezone' => 'UTC'])
            ->assertForbidden();
    }

    public function test_teachers_only_see_and_manage_their_own_classes()
    {
        $mine = $this->classroom();
        $other = $this->teacher();

        $this->actingAs($other)->get(route('teacher.classes.show', $mine))->assertForbidden();
        $this->actingAs($other)->patch(route('teacher.classes.update', $mine), ['name' => 'Hijacked', 'timezone' => 'UTC'])->assertForbidden();
        $this->actingAs($other)->post(route('teacher.classes.join-code', $mine))->assertForbidden();
        $this->actingAs($other)->get(route('teacher.classes.report', $mine))->assertForbidden();
        $this->actingAs($other)->post(route('teacher.classes.students.store', $mine), ['names' => 'X Y', 'school_consent' => '1'])->assertForbidden();

        $this->actingAs($other)->get(route('teacher.classes'))
            ->assertInertia(fn ($page) => $page->component('teacher/classes/index')->has('classes', 0));

        $this->actingAs($mine->teacher)->get(route('teacher.classes.show', $mine))
            ->assertInertia(fn ($page) => $page->component('teacher/classes/show')->where('classroom.joinCode', $mine->join_code));
    }

    public function test_a_student_joins_with_a_code_in_any_format()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $typed = strtolower(substr($classroom->join_code, 0, 4).'-'.substr($classroom->join_code, 4));

        $this->actingAs($student)->post(route('classes.join'), ['code' => $typed])
            ->assertRedirect(route('classes.show', $classroom));

        $this->assertTrue($classroom->hasStudent($student));

        // Joining again is harmless.
        $this->actingAs($student)->post(route('classes.join'), ['code' => $classroom->join_code])->assertRedirect();
        $this->assertSame(1, ClassMember::query()->where('class_id', $classroom->id)->count());
    }

    public function test_invalid_disabled_and_archived_codes_are_rejected()
    {
        $student = $this->student();

        $this->actingAs($student)->post(route('classes.join'), ['code' => 'NOPE2345'])->assertSessionHasErrors('code');

        $disabled = $this->classroom();
        $disabled->forceFill(['join_enabled' => false])->save();
        $this->actingAs($student)->post(route('classes.join'), ['code' => $disabled->join_code])->assertSessionHasErrors('code');

        $archived = $this->classroom();
        $archived->forceFill(['archived_at' => now()])->save();
        $this->actingAs($student)->post(route('classes.join'), ['code' => $archived->join_code])->assertSessionHasErrors('code');

        $expired = $this->classroom();
        $expired->forceFill(['join_code_expires_at' => now()->subMinute()])->save();
        $this->actingAs($student)->post(route('classes.join'), ['code' => $expired->join_code])->assertSessionHasErrors('code');

        $this->assertSame(0, ClassMember::query()->where('user_id', $student->id)->count());
    }

    public function test_regenerating_the_code_retires_the_old_one()
    {
        $classroom = $this->classroom();
        $old = $classroom->join_code;

        $this->actingAs($classroom->teacher)->post(route('teacher.classes.join-code', $classroom))->assertRedirect();

        $this->assertNotSame($old, $classroom->refresh()->join_code);
        $this->actingAs($this->student())->post(route('classes.join'), ['code' => $old])->assertSessionHasErrors('code');
    }

    public function test_removed_students_cannot_rejoin_but_students_who_left_can()
    {
        $classroom = $this->classroom();
        [$removed, $leaver] = [$this->student(), $this->student()];
        $this->enrol($classroom, $removed, $leaver);

        $this->actingAs($classroom->teacher)
            ->delete(route('teacher.classes.students.destroy', ['classroom' => $classroom, 'student' => $removed]))
            ->assertRedirect();
        $this->actingAs($removed)->post(route('classes.join'), ['code' => $classroom->join_code])->assertSessionHasErrors('code');
        $this->assertFalse($classroom->hasStudent($removed));

        $this->actingAs($leaver)->delete(route('classes.leave', $classroom))->assertRedirect(route('classes'));
        $this->assertFalse($classroom->hasStudent($leaver));
        $this->actingAs($leaver)->post(route('classes.join'), ['code' => $classroom->join_code])->assertRedirect();
        $this->assertTrue($classroom->hasStudent($leaver));
    }

    public function test_only_members_can_open_a_class_and_its_work()
    {
        $classroom = $this->classroom();
        $member = $this->student();
        $outsider = $this->student();
        $this->enrol($classroom, $member);
        $assignment = $this->assignment($classroom);
        $competition = $this->competition($classroom);

        $this->actingAs($member)->get(route('classes.show', $classroom))
            ->assertInertia(fn ($page) => $page->component('classes/show')->has('assignments', 1)->has('competitions', 1));
        $this->actingAs($member)->get(route('assignments.show', $assignment))->assertOk();
        $this->actingAs($member)->get(route('competitions.show', $competition))->assertOk();

        $this->actingAs($outsider)->get(route('classes.show', $classroom))->assertForbidden();
        $this->actingAs($outsider)->get(route('assignments.show', $assignment))->assertForbidden();
        $this->actingAs($outsider)->get(route('competitions.show', $competition))->assertForbidden();
        $this->actingAs($outsider)->postJson(route('typing-sessions.store'), ['type' => 'assignment', 'assignment_id' => $assignment->id])->assertForbidden();
        $this->actingAs($outsider)->postJson(route('typing-sessions.store'), ['type' => 'competition', 'competition_id' => $competition->id])->assertForbidden();
    }

    public function test_draft_assignments_are_hidden_from_students()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);
        $draft = $this->assignment($classroom, ['status' => 'draft']);

        $this->actingAs($student)->get(route('assignments.show', $draft))->assertForbidden();
        $this->actingAs($student)->get(route('classes.show', $classroom))
            ->assertInertia(fn ($page) => $page->has('assignments', 0));
    }

    public function test_announcements_are_posted_by_the_teacher_and_seen_by_the_class()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);

        $this->actingAs($classroom->teacher)
            ->post(route('teacher.classes.announcements.store', $classroom), ['body' => 'Test on Friday!'])
            ->assertRedirect();
        $this->actingAs($student)
            ->post(route('teacher.classes.announcements.store', $classroom), ['body' => 'Spam'])
            ->assertForbidden();

        $this->actingAs($student)->get(route('classes.show', $classroom))
            ->assertInertia(fn ($page) => $page->has('announcements', 1)->where('announcements.0.body', 'Test on Friday!'));
    }

    public function test_archiving_keeps_the_class_but_stops_joins()
    {
        $classroom = $this->classroom();

        $this->actingAs($classroom->teacher)->post(route('teacher.classes.archive', $classroom), ['archived' => true])->assertRedirect();
        $this->assertTrue($classroom->refresh()->isArchived());
        $this->assertFalse($classroom->acceptsJoins());

        $this->actingAs($classroom->teacher)->post(route('teacher.classes.archive', $classroom), ['archived' => false])->assertRedirect();
        $this->assertFalse($classroom->refresh()->isArchived());
    }

    public function test_teacher_pages_render()
    {
        $classroom = $this->classroom();
        $teacher = $classroom->teacher;
        $student = $this->student();
        $this->enrol($classroom, $student);
        $assignment = $this->assignment($classroom);
        $competition = $this->competition($classroom);

        $this->actingAs($teacher)->get(route('teacher.dashboard'))
            ->assertInertia(fn ($page) => $page->component('teacher/dashboard')->where('stats.classes', 1)->where('stats.students', 1));
        $this->actingAs($teacher)->get(route('teacher.students'))
            ->assertInertia(fn ($page) => $page->component('teacher/students/index')->has('students', 1));
        $this->actingAs($teacher)->get(route('teacher.students.show', $student))
            ->assertInertia(fn ($page) => $page->component('teacher/students/show'));
        $this->actingAs($teacher)->get(route('teacher.assignments'))
            ->assertInertia(fn ($page) => $page->component('teacher/assignments/index')->has('assignments', 1));
        $this->actingAs($teacher)->get(route('teacher.assignments.create'))
            ->assertInertia(fn ($page) => $page->component('teacher/assignments/create')->has('classes', 1));
        $this->actingAs($teacher)->get(route('teacher.assignments.show', $assignment))
            ->assertInertia(fn ($page) => $page->component('teacher/assignments/show')->has('submissions', 1));
        $this->actingAs($teacher)->get(route('teacher.competitions'))
            ->assertInertia(fn ($page) => $page->component('teacher/competitions/index')->has('competitions', 1));
        $this->actingAs($teacher)->get(route('teacher.competitions.create'))
            ->assertInertia(fn ($page) => $page->component('teacher/competitions/create'));
        $this->actingAs($teacher)->get(route('teacher.competitions.show', $competition))
            ->assertInertia(fn ($page) => $page->component('teacher/competitions/show'));
        $this->actingAs($teacher)->get(route('teacher.reports'))
            ->assertInertia(fn ($page) => $page->component('teacher/reports/index')->has('classes', 1));
    }

    public function test_teachers_cannot_view_students_outside_their_classes()
    {
        $teacher = $this->teacher();
        $this->classroom($teacher);

        $this->actingAs($teacher)->get(route('teacher.students.show', $this->student()))->assertNotFound();
    }
}
