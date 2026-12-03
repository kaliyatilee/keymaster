<?php

namespace App\Http\Controllers\Typing;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        $courses = Course::query()->published()
            ->withCount(['lessons' => fn ($q) => $q->where('status', 'published')])
            ->get();

        $passed = $this->passedLessonIds($request->user());

        return Inertia::render('courses/index', [
            'courses' => $courses->map(fn (Course $course) => [
                'slug' => $course->slug,
                'title' => $course->title,
                'description' => $course->description,
                'level' => $course->level,
                'lessonsCount' => (int) $course->getAttribute('lessons_count'),
                'lessonsPassed' => $passed === null ? null : Lesson::query()
                    ->where('course_id', $course->id)
                    ->whereIn('id', $passed)
                    ->count(),
            ]),
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status === 'published', 404);

        $lessons = $course->lessons()->published()->get();
        /** @var User|null $user */
        $user = $request->user();
        $progress = $user === null
            ? collect()
            : LessonProgress::query()
                ->where('user_id', $user->id)
                ->whereIn('lesson_id', $lessons->pluck('id'))
                ->get()
                ->keyBy('lesson_id');

        return Inertia::render('courses/show', [
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'description' => $course->description,
                'level' => $course->level,
            ],
            'signedIn' => $user !== null,
            'lessons' => $lessons->map(fn (Lesson $lesson) => [
                'slug' => $lesson->slug,
                'title' => $lesson->title,
                'description' => $lesson->description,
                'difficulty' => $lesson->difficulty,
                'estimatedMinutes' => $lesson->estimated_minutes,
                'passingAccuracy' => $lesson->passingAccuracy(),
                'targetWpm' => $lesson->target_wpm,
                'timed' => $lesson->time_limit_seconds !== null,
                'status' => $progress->get($lesson->id)?->status ?? 'not_started',
                'bestWpm' => ($p = $progress->get($lesson->id)) !== null && $p->best_net_wpm !== null ? (float) $p->best_net_wpm : null,
            ]),
        ]);
    }

    /**
     * @return Collection<int, int>|null
     */
    private function passedLessonIds(?User $user): ?Collection
    {
        if ($user === null) {
            return null;
        }

        return LessonProgress::query()
            ->where('user_id', $user->id)
            ->where('status', 'passed')
            ->pluck('lesson_id');
    }
}
