<?php

namespace App\Domain\Classrooms\Actions;

use App\Domain\Admin\AuditLogger;
use App\Domain\Billing\ClassCapacity;
use App\Domain\Classrooms\JoinCode;
use App\Enums\RoleName;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ManageMembership
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ClassCapacity $capacity,
    ) {}

    /**
     * A student joins with a code. Students removed by their teacher cannot
     * rejoin with the code; students who left on their own can.
     */
    public function join(User $student, string $code): Classroom
    {
        $classroom = Classroom::query()->where('join_code', JoinCode::normalise($code))->first();

        if ($classroom === null || ! $classroom->acceptsJoins()) {
            throw ValidationException::withMessages(['code' => 'That code is not valid or the class is not accepting new students. Check it with your teacher.']);
        }

        if ($classroom->teacher_id === $student->id) {
            throw ValidationException::withMessages(['code' => 'You teach this class.']);
        }

        if (! $student->hasRole(RoleName::Student)) {
            throw ValidationException::withMessages(['code' => 'Only student accounts can join a class.']);
        }

        $existing = ClassMember::query()->where('class_id', $classroom->id)->where('user_id', $student->id)->first();

        if ($existing !== null) {
            if ($existing->status === 'removed') {
                throw ValidationException::withMessages(['code' => 'Your teacher removed you from this class. Ask them to add you again.']);
            }

            return $classroom;
        }

        $this->capacity->assertCanAddStudents($classroom);

        (new ClassMember)->forceFill([
            'class_id' => $classroom->id,
            'user_id' => $student->id,
            'role' => 'student',
            'status' => 'active',
            'joined_at' => now(),
        ])->save();

        $this->audit->record('class.joined', $classroom, actor: $student);

        return $classroom;
    }

    public function add(Classroom $classroom, User $student, User $teacher): void
    {
        $member = ClassMember::query()->where('class_id', $classroom->id)->where('user_id', $student->id)->first()
            ?? (new ClassMember)->forceFill(['class_id' => $classroom->id, 'user_id' => $student->id, 'joined_at' => now()]);

        $member->forceFill(['role' => 'student', 'status' => 'active', 'removed_at' => null])->save();

        $this->audit->record('class.student_added', $classroom, new: ['user_id' => $student->id], actor: $teacher);
    }

    public function leave(User $student, Classroom $classroom): void
    {
        ClassMember::query()
            ->where('class_id', $classroom->id)
            ->where('user_id', $student->id)
            ->where('role', 'student')
            ->delete();

        $this->audit->record('class.left', $classroom, actor: $student);
    }

    public function remove(User $teacher, Classroom $classroom, User $student): void
    {
        ClassMember::query()
            ->where('class_id', $classroom->id)
            ->where('user_id', $student->id)
            ->update(['status' => 'removed', 'removed_at' => now()]);

        $this->audit->record('class.student_removed', $classroom, old: ['user_id' => $student->id], actor: $teacher);
    }
}
