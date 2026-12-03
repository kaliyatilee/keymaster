<?php

namespace App\Http\Controllers\Typing;

use App\Domain\Typing\Actions\SubmitTypingAttempt;
use App\Domain\Typing\Exceptions\TypingSessionUnavailable;
use App\Domain\Typing\TypingPresenter;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\TypingSession;
use App\Models\User;
use App\Models\UserStatistic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TypingAttemptController extends Controller
{
    public function store(Request $request, TypingSession $session, SubmitTypingAttempt $submit): JsonResponse
    {
        Gate::authorize('submit', $session);

        $data = $request->validate([
            'events' => ['present', 'array', 'max:20000'],
            'events.*' => ['array', 'min:2', 'max:3'],
        ]);

        /** @var list<array<int, mixed>> $events */
        $events = array_values($data['events']);

        try {
            $outcome = $submit->handle($session, $events);
        } catch (TypingSessionUnavailable $e) {
            return response()->json(['status' => 'unavailable', 'message' => $e->getMessage()], $e->status());
        }

        if ($outcome->status === 'rejected') {
            return response()->json([
                'status' => 'rejected',
                'message' => 'This attempt could not be verified, so it was not saved.',
                'flags' => $outcome->flags,
            ], 422);
        }

        if ($outcome->status === 'empty' || $outcome->attempt === null || $outcome->result === null) {
            return response()->json(['status' => 'empty', 'message' => 'Nothing was typed, so nothing was saved.']);
        }

        /** @var User $user */
        $user = $request->user();
        $attempt = $outcome->attempt;
        $missed = $outcome->result->missedKeys;
        arsort($missed);

        $lesson = null;

        if ($attempt->context_type === 'lesson' && $attempt->context_id !== null) {
            $model = Lesson::query()->with('course')->find($attempt->context_id);
            $progress = LessonProgress::query()
                ->where('user_id', $user->id)
                ->where('lesson_id', $attempt->context_id)
                ->first();

            if ($model !== null) {
                $next = Lesson::query()->published()
                    ->where('course_id', $model->course_id)
                    ->where('sort_order', '>', $model->sort_order)
                    ->orderBy('sort_order')
                    ->first();

                $lesson = [
                    'passed' => $progress !== null && $progress->isPassed(),
                    'passedNow' => $progress !== null
                        && $progress->first_passed_at !== null
                        && $progress->first_passed_at->gte($attempt->created_at->copy()->subSecond()),
                    'passingAccuracy' => $model->passingAccuracy(),
                    'targetWpm' => $model->target_wpm,
                    'nextLessonUrl' => $next !== null
                        ? route('lessons.show', [$model->course, $next], absolute: false)
                        : null,
                ];
            }
        }

        $stats = UserStatistic::query()->find($user->id);

        return response()->json([
            'status' => 'recorded',
            'attempt' => TypingPresenter::attempt($attempt),
            'flags' => $outcome->flags,
            'missedKeys' => array_slice($missed, 0, 5, true),
            'personalBest' => $stats !== null
                && $attempt->isValid()
                && $attempt->completed
                && (float) $attempt->net_wpm > 0
                && (float) $attempt->net_wpm >= (float) $stats->best_net_wpm,
            'lesson' => $lesson,
            'rewards' => $outcome->rewards?->toArray(),
        ]);
    }
}
