<?php

namespace Tests\Feature\Classroom;

use App\Domain\Billing\SubscriptionManager;
use App\Domain\Classrooms\Actions\ManageClassroom;
use App\Domain\Classrooms\Actions\ManageMembership;
use App\Enums\RoleName;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\Plan;
use App\Models\TextPassage;
use App\Models\User;
use Tests\Feature\Typing\TypingTestCase;

abstract class ClassroomTestCase extends TypingTestCase
{
    /**
     * A teacher on the paid Tutor plan, so classroom tests are not limited
     * by the free plan (limits have their own tests).
     */
    protected function teacher(): User
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        app(SubscriptionManager::class)->extend(Plan::query()->where('key', 'tutor')->firstOrFail(), 1, $teacher);

        return $teacher;
    }

    protected function student(): User
    {
        return User::factory()->create();
    }

    protected function classroom(?User $teacher = null, array $data = []): Classroom
    {
        return app(ManageClassroom::class)->create($teacher ?? $this->teacher(), ['name' => 'Grade 6 Keyboarding', ...$data]);
    }

    protected function enrol(Classroom $classroom, User ...$students): void
    {
        foreach ($students as $student) {
            app(ManageMembership::class)->add($classroom, $student, $classroom->teacher);
        }
    }

    protected function passage(int $minChars = 200): TextPassage
    {
        return TextPassage::query()
            ->where('source', 'system')
            ->where('char_count', '>=', $minChars)
            ->orderByDesc('char_count')
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function assignment(Classroom $classroom, array $attributes = []): Assignment
    {
        $assignment = new Assignment;
        $assignment->forceFill([
            'class_id' => $classroom->id,
            'created_by' => $classroom->teacher_id,
            'title' => 'Passage practice',
            'text_passage_id' => $this->passage(40)->id,
            'target_wpm' => 20,
            'min_accuracy' => 90,
            'opens_at' => now()->subHour(),
            'due_at' => now()->addDays(3),
            'allow_late' => true,
            'status' => 'published',
            ...$attributes,
        ])->save();

        return $assignment->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function competition(Classroom $classroom, array $attributes = []): Competition
    {
        $competition = new Competition;
        $competition->forceFill([
            'class_id' => $classroom->id,
            'created_by' => $classroom->teacher_id,
            'title' => 'Friday showdown',
            'text_passage_id' => $this->passage(250)->id,
            'duration_seconds' => 60,
            'min_accuracy' => 90,
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHour(),
            ...$attributes,
        ])->save();

        return $competition->refresh();
    }
}
