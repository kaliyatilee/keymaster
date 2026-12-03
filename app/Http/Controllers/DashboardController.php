<?php

namespace App\Http\Controllers;

use App\Domain\Typing\TypingPresenter;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $home = $user->homeRouteName();

        if ($home !== 'dashboard') {
            return to_route($home);
        }

        $user->loadMissing('statistics.level', 'profile');
        $stats = $user->statistics;
        $xp = $stats !== null ? $stats->xp_total : 0;
        $level = $stats?->level;
        $next = Level::query()->where('xp_required', '>', $xp)->orderBy('xp_required')->first();

        return Inertia::render('dashboard', [
            'stats' => [
                'level' => $level !== null ? ['number' => $level->level_number, 'name' => $level->name] : null,
                'xp' => $xp,
                'xp_for_next_level' => $next?->xp_required,
                'next_level_name' => $next?->name,
                'best_wpm' => $stats !== null ? (float) $stats->best_net_wpm : 0.0,
                'average_wpm' => $stats?->averageNetWpm(),
                'average_accuracy' => $stats?->averageAccuracy(),
                'attempts' => $stats !== null ? $stats->attempts_count : 0,
                'lessons_completed' => $stats !== null ? $stats->lessons_completed : 0,
                'practice_minutes' => $stats !== null ? intdiv($stats->total_practice_ms, 60000) : 0,
            ],
            'dailyGoalMinutes' => $user->profile !== null ? $user->profile->daily_goal_minutes : 10,
            'todayMinutes' => $this->minutesToday($user),
            'recentAttempts' => $this->recentAttempts($user),
            'nextLesson' => $this->nextLesson($user),
            // Streaks, challenges and leaderboards arrive in Phase 4.
            'streak' => 0,
        ]);
    }

    /**
     * Minutes of valid practice since midnight in the user's own timezone.
     */
    private function minutesToday(User $user): int
    {
        $startOfDay = now($user->timezone)->startOfDay()->utc();

        $ms = (int) TypingAttempt::query()
            ->where('user_id', $user->id)
            ->where('validation_status', 'valid')
            ->where('created_at', '>=', $startOfDay)
            ->sum('elapsed_ms');

        return intdiv($ms, 60000);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentAttempts(User $user): array
    {
        $attempts = TypingAttempt::query()
            ->with('session:id,mode')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $lessons = Lesson::withTrashed()
            ->whereIn('id', $attempts->where('context_type', 'lesson')->pluck('context_id')->filter())
            ->get()
            ->keyBy('id');

        return array_values($attempts->map(fn (TypingAttempt $attempt) => TypingPresenter::attempt(
            $attempt,
            TypingPresenter::label(
                $attempt->session->mode,
                $attempt->context_type === 'lesson' ? $lessons->get((int) $attempt->context_id) : null,
            ),
        ))->all());
    }

    /**
     * The first published lesson, in course order, that the user has not
     * passed yet.
     *
     * @return array{title: string, course: string, url: string, estimatedMinutes: int}|null
     */
    private function nextLesson(User $user): ?array
    {
        $passed = LessonProgress::query()
            ->where('user_id', $user->id)
            ->where('status', 'passed')
            ->pluck('lesson_id');

        $lesson = Lesson::query()
            ->published()
            ->select('lessons.*')
            ->join('courses', 'courses.id', '=', 'lessons.course_id')
            ->where('courses.status', 'published')
            ->whereNull('courses.deleted_at')
            ->whereNotIn('lessons.id', $passed)
            ->orderBy('courses.sort_order')
            ->orderBy('lessons.sort_order')
            ->with('course')
            ->first();

        if ($lesson === null) {
            return null;
        }

        return [
            'title' => $lesson->title,
            'course' => $lesson->course->title,
            'url' => route('lessons.show', [$lesson->course, $lesson], absolute: false),
            'estimatedMinutes' => $lesson->estimated_minutes,
        ];
    }
}
