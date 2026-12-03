<?php

namespace App\Http\Controllers\Typing;

use App\Domain\Typing\Actions\StartTypingSession;
use App\Domain\Typing\TypingTestTextBuilder;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public typing test. Signed-in learners get a real, saved session;
 * guests type the same kind of text but nothing is stored.
 */
class TypingTestController extends Controller
{
    public function __invoke(Request $request, TypingTestTextBuilder $text): Response
    {
        $duration = (int) $request->integer('duration', 60);

        if (! in_array($duration, StartTypingSession::TEST_DURATIONS, true)) {
            $duration = 60;
        }

        /** @var User|null $user */
        $user = $request->user();
        $canSave = $user !== null
            && $user->isActive()
            && $user->hasVerifiedEmail()
            && $user->hasPermission('practice.use');

        return Inertia::render('public/typing-test', [
            'duration' => $duration,
            'durations' => StartTypingSession::TEST_DURATIONS,
            'canSave' => $canSave,
            'guestText' => $canSave ? null : $text->build($duration),
        ]);
    }
}
