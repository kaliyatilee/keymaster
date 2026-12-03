<?php

namespace App\Domain\Billing;

use App\Models\Classroom;
use App\Models\School;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Enforces plan limits when classes are created and students are added.
 * Existing classes and students are never removed when a plan ends; only
 * new additions beyond the free plan are blocked.
 */
class ClassCapacity
{
    public function __construct(private readonly Entitlements $entitlements) {}

    public function assertCanCreateClass(User $teacher, string $field = 'name'): void
    {
        $school = $this->entitlements->schoolOf($teacher);
        $limits = $school !== null ? $this->entitlements->forSchool($school) : $this->entitlements->forUser($teacher);
        $max = $limits->max('max_classes');

        if ($max === null) {
            return;
        }

        $query = Classroom::query()->whereNull('archived_at');
        $count = $school !== null
            ? $query->where('school_id', $school->id)->count()
            : $query->where('teacher_id', $teacher->id)->whereNull('school_id')->count();

        if ($count >= $max) {
            throw ValidationException::withMessages([$field => $this->message(
                "Your {$limits->plan->name} plan allows {$max} active ".($max === 1 ? 'class' : 'classes').'.',
                $school,
            )]);
        }
    }

    public function assertCanAddStudents(Classroom $classroom, int $count = 1, string $field = 'code'): void
    {
        $limits = $this->entitlements->forClassroom($classroom);
        $perClass = $limits->max('max_students_per_class');

        if ($perClass !== null && $classroom->students()->count() + $count > $perClass) {
            throw ValidationException::withMessages([$field => $this->message(
                "This class is full: the {$limits->plan->name} plan allows {$perClass} students per class.",
                $limits->school,
                forStudent: $field === 'code',
            )]);
        }

        $total = $limits->max('max_students_total');

        if ($total !== null && $limits->school !== null && $limits->school->studentCount() + $count > $total) {
            throw ValidationException::withMessages([$field => $this->message(
                "The school's {$limits->plan->name} plan allows {$total} students in total.",
                $limits->school,
                forStudent: $field === 'code',
            )]);
        }
    }

    public function assertCanCreateManagedAccounts(Classroom $classroom, string $field = 'names'): void
    {
        $limits = $this->entitlements->forClassroom($classroom);

        if (! $limits->allows('managed_accounts')) {
            throw ValidationException::withMessages([$field => $this->message(
                'Creating student logins needs a paid plan or a school account. Students who have their own account can still join with the code.',
                $limits->school,
            )]);
        }
    }

    private function message(string $reason, ?School $school, bool $forStudent = false): string
    {
        if ($forStudent) {
            return $reason.' Ask your teacher.';
        }

        return $reason.($school !== null
            ? ' A school administrator can upgrade on the Billing page.'
            : ' Upgrade on the Billing page for more.');
    }
}
