<?php

namespace App\Domain\Identity\Listeners;

use App\Domain\Identity\Actions\BecomeTeacher;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

/**
 * Someone who ticked "I'm a teacher" at sign-up becomes a teacher as soon
 * as they verify their email, if they are an adult. (Before Phase 7 this
 * needed an administrator unless the domain was on an approved list.)
 */
class AutoApproveTeacherByDomain
{
    public function __construct(private readonly BecomeTeacher $becomeTeacher) {}

    public function handle(Verified $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || ! $user->isAwaitingTeacherApproval()) {
            return;
        }

        if ($this->becomeTeacher->canTeach($user)) {
            $this->becomeTeacher->handle($user);
        }
    }
}
