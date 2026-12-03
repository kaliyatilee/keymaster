<?php

namespace App\Domain\Classrooms;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Competition;

/**
 * Shapes classroom models for the pages. Dates are ISO strings; the browser
 * shows them in the viewer's time zone.
 */
final class ClassroomPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function classroom(Classroom $classroom, bool $withCode = false): array
    {
        return [
            'id' => $classroom->id,
            'name' => $classroom->name,
            'description' => $classroom->description,
            'gradeLevel' => $classroom->grade_level,
            'archived' => $classroom->isArchived(),
            // withCount() is optional; strict mode forbids reading a missing attribute.
            'studentCount' => array_key_exists('students_count', $classroom->getAttributes())
                ? (int) $classroom->getAttribute('students_count')
                : $classroom->students()->count(),
            'teacher' => $classroom->teacher->profile !== null ? $classroom->teacher->profile->display_name : $classroom->teacher->name,
        ] + ($withCode ? [
            'joinCode' => $classroom->join_code,
            'joinEnabled' => $classroom->join_enabled,
            'timezone' => $classroom->timezone,
        ] : []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function assignment(Assignment $assignment): array
    {
        return [
            'id' => $assignment->id,
            'classId' => $assignment->class_id,
            'className' => $assignment->classroom->name,
            'title' => $assignment->title,
            'instructions' => $assignment->instructions,
            'content' => $assignment->lesson !== null
                ? 'Lesson: '.$assignment->lesson->title
                : 'Text: '.($assignment->passage->title ?? 'Custom text'),
            'timeLimitSeconds' => $assignment->time_limit_seconds,
            'targetWpm' => $assignment->target_wpm,
            'minAccuracy' => $assignment->minAccuracy(),
            'maxAttempts' => $assignment->max_attempts,
            'opensAt' => $assignment->opens_at->toISOString(),
            'dueAt' => $assignment->due_at->toISOString(),
            'allowLate' => $assignment->allow_late,
            'status' => $assignment->status,
            'open' => $assignment->isOpenFor(now()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function competition(Competition $competition): array
    {
        return [
            'id' => $competition->id,
            'classId' => $competition->class_id,
            'className' => $competition->classroom->name,
            'title' => $competition->title,
            'description' => $competition->description,
            'passageTitle' => $competition->passage->title ?? 'Class passage',
            'durationSeconds' => $competition->duration_seconds,
            'minAccuracy' => $competition->minAccuracy(),
            'startsAt' => $competition->starts_at->toISOString(),
            'endsAt' => $competition->ends_at->toISOString(),
            'phase' => $competition->phase(),
            'status' => $competition->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function announcement(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'body' => $announcement->body,
            'author' => $announcement->author->profile !== null ? $announcement->author->profile->display_name : $announcement->author->name,
            'createdAt' => $announcement->created_at->toISOString(),
        ];
    }

    /**
     * Standings: scored participants by rank (final once finished), then
     * those who tried without a qualifying score.
     *
     * @return list<array{rank: int|null, userId: int, name: string, score: float|null, accuracy: float|null, attempts: int}>
     */
    public static function standings(Competition $competition): array
    {
        $participants = $competition->participants()
            ->with('user.profile')
            ->orderByRaw('score is null')
            ->orderByDesc('score')
            ->orderByDesc('accuracy')
            ->orderBy('achieved_at')
            ->get();

        $rows = [];
        $rank = 0;

        foreach ($participants as $index => $p) {
            if ($p->score !== null) {
                $rank = $p->final_rank ?? $index + 1;
            }

            $rows[] = [
                'rank' => $p->score !== null ? $rank : null,
                'userId' => $p->user_id,
                'name' => $p->user->profile !== null ? $p->user->profile->display_name : $p->user->username,
                'score' => $p->score !== null ? (float) $p->score : null,
                'accuracy' => $p->accuracy !== null ? (float) $p->accuracy : null,
                'attempts' => $p->attempts_count,
            ];
        }

        return $rows;
    }
}
