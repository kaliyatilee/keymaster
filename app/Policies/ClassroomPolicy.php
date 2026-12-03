<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Classroom;
use App\Models\User;

/**
 * Teachers manage only classes they own or co-teach; students see only
 * classes they are active members of. Administrators can do both.
 */
class ClassroomPolicy
{
    public function view(User $user, Classroom $classroom): bool
    {
        return $user->hasRole(RoleName::Admin) || $classroom->isTaughtBy($user) || $classroom->hasStudent($user);
    }

    public function manage(User $user, Classroom $classroom): bool
    {
        return $user->hasRole(RoleName::Admin)
            || ($user->hasPermission('classes.manage') && $classroom->isTaughtBy($user));
    }
}
