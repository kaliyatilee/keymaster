<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function __construct(private readonly ClassroomPolicy $classrooms) {}

    public function view(User $user, Assignment $assignment): bool
    {
        if ($this->classrooms->manage($user, $assignment->classroom)) {
            return true;
        }

        return $assignment->status !== 'draft' && $assignment->classroom->hasStudent($user);
    }

    public function manage(User $user, Assignment $assignment): bool
    {
        return $this->classrooms->manage($user, $assignment->classroom);
    }
}
