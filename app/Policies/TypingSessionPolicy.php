<?php

namespace App\Policies;

use App\Models\TypingSession;
use App\Models\User;

class TypingSessionPolicy
{
    /** Only the learner the session was issued to can submit it. */
    public function submit(User $user, TypingSession $session): bool
    {
        return $session->user_id === $user->id;
    }
}
