<?php

namespace App\Policies;

use App\Models\Competition;
use App\Models\User;

class CompetitionPolicy
{
    public function __construct(private readonly ClassroomPolicy $classrooms) {}

    public function view(User $user, Competition $competition): bool
    {
        return $this->classrooms->view($user, $competition->classroom);
    }

    public function manage(User $user, Competition $competition): bool
    {
        return $this->classrooms->manage($user, $competition->classroom);
    }
}
