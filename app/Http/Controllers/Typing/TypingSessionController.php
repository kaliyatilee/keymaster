<?php

namespace App\Http\Controllers\Typing;

use App\Domain\Content\PracticeTextGenerator;
use App\Domain\Typing\Actions\StartTypingSession;
use App\Domain\Typing\TypingPresenter;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Challenge;
use App\Models\Competition;
use App\Models\Lesson;
use App\Models\TypingSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class TypingSessionController extends Controller
{
    public function store(Request $request, StartTypingSession $start): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['test', 'practice', 'lesson', 'custom', 'challenge', 'assignment', 'competition', 'certificate'])],
            'challenge' => ['required_if:type,challenge', 'string', 'max:100'],
            'duration' => ['required_if:type,test', 'integer', Rule::in(StartTypingSession::TEST_DURATIONS)],
            'mode' => ['required_if:type,practice', 'string', Rule::in(PracticeTextGenerator::MODES)],
            'lesson_id' => ['required_if:type,lesson', 'integer'],
            'text' => ['required_if:type,custom', 'string', 'min:20', 'max:3000'],
            'assignment_id' => ['required_if:type,assignment', 'integer'],
            'competition_id' => ['required_if:type,competition', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            $session = match ((string) $data['type']) {
                'test' => $start->forTest($user, (int) $data['duration']),
                'practice' => $start->forPractice($user, (string) $data['mode']),
                'lesson' => $start->forLesson($user, Lesson::query()->published()->findOrFail((int) $data['lesson_id'])),
                'challenge' => $this->startChallenge($start, $user, (string) $data['challenge']),
                'assignment' => $start->forAssignment($user, $this->assignment((int) $data['assignment_id'], $user)),
                'competition' => $start->forCompetition($user, $this->competition((int) $data['competition_id'], $user)),
                'certificate' => $start->forCertificate($user),
                default => $start->forCustomText($user, (string) $data['text']),
            };
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['session' => TypingPresenter::session($session)], 201);
    }

    private function assignment(int $id, User $user): Assignment
    {
        $assignment = Assignment::query()->whereKey($id)->firstOrFail();
        Gate::forUser($user)->authorize('view', $assignment);

        return $assignment;
    }

    private function competition(int $id, User $user): Competition
    {
        $competition = Competition::query()->whereKey($id)->firstOrFail();
        Gate::forUser($user)->authorize('view', $competition);

        return $competition;
    }

    private function startChallenge(StartTypingSession $start, User $user, string $slug): TypingSession
    {
        $challenge = Challenge::query()->where('slug', $slug)->firstOrFail();

        abort_unless($challenge->isOpen(), 410, 'This challenge has closed.');

        return $start->forChallenge($user, $challenge);
    }
}
