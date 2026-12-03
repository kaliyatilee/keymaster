<?php

namespace App\Http\Controllers\Typing;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LessonController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson): Response
    {
        abort_unless(
            $lesson->course_id === $course->id && $lesson->status === 'published' && $course->status === 'published',
            404,
        );

        $progress = LessonProgress::query()
            ->where('user_id', $request->user()?->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        return Inertia::render('lessons/show', [
            'course' => ['slug' => $course->slug, 'title' => $course->title],
            'lesson' => [
                'id' => $lesson->id,
                'slug' => $lesson->slug,
                'title' => $lesson->title,
                'description' => $lesson->description,
                'instructions' => $lesson->instructions,
                'passingAccuracy' => $lesson->passingAccuracy(),
                'targetWpm' => $lesson->target_wpm,
                'timeLimitSeconds' => $lesson->time_limit_seconds,
                'backspaceMode' => $lesson->backspace_mode,
            ],
            'progress' => $progress === null ? null : [
                'status' => $progress->status,
                'bestWpm' => $progress->best_net_wpm !== null ? (float) $progress->best_net_wpm : null,
                'bestAccuracy' => $progress->best_accuracy !== null ? (float) $progress->best_accuracy : null,
                'attempts' => $progress->attempts_count,
            ],
            'request' => ['type' => 'lesson', 'lesson_id' => $lesson->id],
        ]);
    }
}
