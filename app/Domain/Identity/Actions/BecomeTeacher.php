<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Admin\AuditLogger;
use App\Enums\AccountType;
use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Any adult with their own verified account can teach, without waiting
 * for an administrator. The free plan limits what they can do (one class
 * of 5 students who join with a code; no child logins).
 */
class BecomeTeacher
{
    public function __construct(
        private readonly AssignRole $roles,
        private readonly AuditLogger $audit,
    ) {}

    public function canTeach(User $user): bool
    {
        $age = $user->age();

        return $user->isActive()
            && $user->account_type === AccountType::Self
            && $user->email !== null
            && $user->hasVerifiedEmail()
            && $age !== null
            && $age >= 18;
    }

    public function handle(User $user): void
    {
        if ($user->hasRole(RoleName::Teacher)) {
            return;
        }

        if (! $this->canTeach($user)) {
            throw ValidationException::withMessages(['teach' => 'Teaching is available to adults (18+) with a verified email address.']);
        }

        $this->roles->handle($user, RoleName::Teacher);
        $user->forceFill(['teacher_request_declined_at' => null])->save();
        $this->audit->record('teacher.self_service', $user, actor: $user);
    }
}
