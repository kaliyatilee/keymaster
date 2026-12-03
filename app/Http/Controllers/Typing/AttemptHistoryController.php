<?php

namespace App\Http\Controllers\Typing;

use App\Domain\Typing\TypingPresenter;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttemptHistoryController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $attempts = TypingAttempt::query()
            ->with('session:id,mode')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->paginate(20);

        $lessons = Lesson::withTrashed()
            ->whereIn('id', $attempts->getCollection()->where('context_type', 'lesson')->pluck('context_id')->filter())
            ->get()
            ->keyBy('id');

        return Inertia::render('history/index', [
            'attempts' => $attempts->through(fn (TypingAttempt $attempt) => TypingPresenter::attempt(
                $attempt,
                TypingPresenter::label(
                    $attempt->session->mode,
                    $attempt->context_type === 'lesson' ? $lessons->get((int) $attempt->context_id) : null,
                ),
            )),
        ]);
    }
}
