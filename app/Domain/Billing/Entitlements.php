<?php

namespace App\Domain\Billing;

use App\Models\Classroom;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\Subscription;
use App\Models\User;

/**
 * Resolves the limits that apply: a class in a school uses the school's
 * plan; anything else uses the teacher's own plan.
 */
class Entitlements
{
    public function forUser(User $user): Limits
    {
        $subscription = Subscription::query()->current()->where('user_id', $user->id)->with('plan')->latest('ends_at')->first();

        return $subscription !== null
            ? new Limits($subscription->plan, $subscription)
            : new Limits(Plan::freeFor('individual'));
    }

    public function forSchool(School $school): Limits
    {
        $subscription = Subscription::query()->current()->where('school_id', $school->id)->with('plan')->latest('ends_at')->first();

        return $subscription !== null
            ? new Limits($subscription->plan, $subscription, $school)
            : new Limits(Plan::freeFor('school'), null, $school);
    }

    public function forClassroom(Classroom $classroom): Limits
    {
        $school = $classroom->school_id !== null ? School::query()->find($classroom->school_id) : null;

        return $school !== null ? $this->forSchool($school) : $this->forUser($classroom->teacher);
    }

    /** The school a teacher actively belongs to, if any. */
    public function schoolOf(User $user): ?School
    {
        $membership = SchoolUser::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('school')
            ->first();

        return $membership?->school;
    }

    public function adminSchoolOf(User $user): ?School
    {
        $school = $this->schoolOf($user);

        return $school !== null && $school->isAdmin($user) ? $school : null;
    }

    /**
     * No ads for anyone on a paid plan, directly or through their school.
     */
    public function isAdFree(User $user): bool
    {
        if ($this->forUser($user)->allows('ad_free')) {
            return true;
        }

        $school = $this->schoolOf($user);

        return $school !== null && $this->forSchool($school)->allows('ad_free');
    }
}
