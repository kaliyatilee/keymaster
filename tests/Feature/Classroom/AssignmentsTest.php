<?php

namespace Tests\Feature\Classroom;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Lesson;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AssignmentsTest extends ClassroomTestCase
{
    public function test_a_teacher_creates_an_assignment_from_a_lesson_or_their_own_text()
    {
        $classroom = $this->classroom();
        $lesson = Lesson::query()->published()->firstOrFail();

        $base = [
            'class_id' => $classroom->id,
            'target_wpm' => 25,
            'min_accuracy' => 92,
            'opens_at' => now()->toIso8601String(),
            'due_at' => now()->addWeek()->toIso8601String(),
            'allow_late' => 0,
            'publish' => 1,
        ];

        $this->actingAs($classroom->teacher)->post(route('teacher.assignments.store'), [
            ...$base, 'title' => 'Lesson one', 'content_type' => 'lesson', 'lesson_id' => $lesson->id,
        ])->assertRedirect();

        $this->actingAs($classroom->teacher)->post(route('teacher.assignments.store'), [
            ...$base, 'title' => 'Our text', 'content_type' => 'custom',
            'custom_text' => 'The quick brown fox jumps over the lazy dog near the river bank.',
            'publish' => 0,
        ])->assertRedirect();

        $fromLesson = Assignment::query()->where('title', 'Lesson one')->firstOrFail();
        $this->assertSame($lesson->id, $fromLesson->lesson_id);
        $this->assertSame('published', $fromLesson->status);
        $this->assertFalse($fromLesson->allow_late);

        $custom = Assignment::query()->where('title', 'Our text')->firstOrFail();
        $this->assertSame('draft', $custom->status);
        $this->assertDatabaseHas('text_passages', ['id' => $custom->text_passage_id, 'source' => 'teacher', 'owner_id' => $classroom->teacher_id]);
    }

    public function test_teachers_cannot_assign_to_other_classes_or_use_other_teachers_texts()
    {
        $classroom = $this->classroom();
        $other = $this->teacher();

        $this->actingAs($other)->post(route('teacher.assignments.store'), [
            'class_id' => $classroom->id, 'title' => 'Sneaky', 'content_type' => 'passage',
            'text_passage_id' => $this->passage()->id, 'target_wpm' => 10, 'min_accuracy' => 90,
            'opens_at' => now()->toIso8601String(), 'due_at' => now()->addDay()->toIso8601String(),
        ])->assertForbidden();

        $assignment = $this->assignment($classroom);
        $this->actingAs($other)->get(route('teacher.assignments.show', $assignment))->assertForbidden();
        $this->actingAs($other)->patch(route('teacher.assignments.status', $assignment), ['status' => 'closed'])->assertForbidden();
        $this->actingAs($other)->get(route('teacher.assignments.report', $assignment))->assertForbidden();
    }

    public function test_students_type_the_assignment_text_and_their_best_result_is_kept()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);
        $assignment = $this->assignment($classroom, ['target_wpm' => 20, 'min_accuracy' => 90]);

        // A sloppy first attempt.
        $session = $this->startTyping($student, ['type' => 'assignment', 'assignment_id' => $assignment->id]);
        $this->assertSame($assignment->passage->body, $session['text']);
        $this->submit($student, $session['id'], $this->typeLog($session['text'], range(0, 300, 5)))->assertOk();

        $submission = AssignmentSubmission::query()->where('assignment_id', $assignment->id)->where('user_id', $student->id)->firstOrFail();
        $this->assertSame('attempted', $submission->status);
        $this->assertSame(1, $submission->attempts_count);
        $this->assertNull($submission->met_target_at);

        // A clean second attempt meets the target.
        $session = $this->startTyping($student, ['type' => 'assignment', 'assignment_id' => $assignment->id]);
        $this->submit($student, $session['id'], $this->typeLog($session['text']))->assertOk();

        $submission->refresh();
        $this->assertSame('met_target', $submission->status);
        $this->assertSame(2, $submission->attempts_count);
        $this->assertNotNull($submission->met_target_at);
        $this->assertSame(100.0, (float) $submission->best_accuracy);
        $best = $submission->best_typing_attempt_id;

        // A slower but accurate third attempt doesn't replace the best.
        $session = $this->startTyping($student, ['type' => 'assignment', 'assignment_id' => $assignment->id]);
        $this->submit($student, $session['id'], $this->typeLog($session['text'], [], [400, 420, 390]))->assertOk();

        $this->assertSame($best, $submission->refresh()->best_typing_attempt_id);
        $this->assertSame(3, $submission->attempts_count);
    }

    public function test_attempt_limits_and_windows_are_enforced()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);

        $limited = $this->assignment($classroom, ['max_attempts' => 1]);
        $session = $this->startTyping($student, ['type' => 'assignment', 'assignment_id' => $limited->id]);
        $this->submit($student, $session['id'], $this->typeLog($session['text']))->assertOk();
        $this->actingAs($student)->postJson(route('typing-sessions.store'), ['type' => 'assignment', 'assignment_id' => $limited->id])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You have used all your attempts for this assignment.');

        $future = $this->assignment($classroom, ['opens_at' => now()->addDay(), 'due_at' => now()->addDays(2)]);
        $this->actingAs($student)->postJson(route('typing-sessions.store'), ['type' => 'assignment', 'assignment_id' => $future->id])->assertStatus(422);

        $closedLate = $this->assignment($classroom, ['opens_at' => now()->subDays(3), 'due_at' => now()->subDay(), 'allow_late' => false]);
        $this->actingAs($student)->postJson(route('typing-sessions.store'), ['type' => 'assignment', 'assignment_id' => $closedLate->id])->assertStatus(422);

        $closed = $this->assignment($classroom, ['status' => 'closed']);
        $this->actingAs($student)->postJson(route('typing-sessions.store'), ['type' => 'assignment', 'assignment_id' => $closed->id])->assertStatus(422);
    }

    public function test_meeting_the_target_after_the_due_date_is_marked_late()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);
        $assignment = $this->assignment($classroom, ['opens_at' => now()->subDays(3), 'due_at' => now()->subHour(), 'allow_late' => true]);

        $session = $this->startTyping($student, ['type' => 'assignment', 'assignment_id' => $assignment->id]);
        $this->submit($student, $session['id'], $this->typeLog($session['text']))->assertOk();

        $this->assertDatabaseHas('assignment_submissions', ['assignment_id' => $assignment->id, 'user_id' => $student->id, 'status' => 'late']);
    }

    public function test_closed_assignments_cannot_be_reopened()
    {
        $classroom = $this->classroom();
        $assignment = $this->assignment($classroom);

        $this->actingAs($classroom->teacher)->patch(route('teacher.assignments.status', $assignment), ['status' => 'closed'])->assertRedirect();
        $this->actingAs($classroom->teacher)->patch(route('teacher.assignments.status', $assignment), ['status' => 'published'])->assertSessionHasErrors('status');
        $this->assertSame('closed', $assignment->refresh()->status);
    }

    public function test_the_assignment_csv_lists_every_student_and_neutralises_formulas()
    {
        $classroom = $this->classroom();
        $done = $this->student();
        $sneaky = $this->student();
        $sneaky->forceFill(['name' => '=HYPERLINK("http://evil")'])->save();
        $this->enrol($classroom, $done, $sneaky);
        $assignment = $this->assignment($classroom);

        $session = $this->startTyping($done, ['type' => 'assignment', 'assignment_id' => $assignment->id]);
        $this->submit($done, $session['id'], $this->typeLog($session['text']))->assertOk();

        $response = $this->actingAs($classroom->teacher)->get(route('teacher.assignments.report', $assignment));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('met_target', $csv);
        $this->assertStringContainsString('not_started', $csv);
        $this->assertStringContainsString("\"'=HYPERLINK(", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_the_database_rejects_assignments_without_content_or_with_a_backwards_window()
    {
        $classroom = $this->classroom();
        $row = [
            'class_id' => $classroom->id, 'created_by' => $classroom->teacher_id, 'title' => 'Bad',
            'opens_at' => now(), 'due_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ];

        foreach ([
            $row,
            [...$row, 'text_passage_id' => $this->passage()->id, 'due_at' => now()->subDay()],
        ] as $bad) {
            try {
                DB::table('assignments')->insert($bad);
                $this->fail('The CHECK constraint should have rejected this row.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('chk_assignments', $e->getMessage());
            }
        }
    }
}
