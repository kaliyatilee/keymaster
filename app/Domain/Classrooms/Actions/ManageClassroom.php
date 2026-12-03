<?php

namespace App\Domain\Classrooms\Actions;

use App\Domain\Admin\AuditLogger;
use App\Domain\Billing\ClassCapacity;
use App\Domain\Billing\Entitlements;
use App\Domain\Classrooms\JoinCode;
use App\Models\Classroom;
use App\Models\User;

class ManageClassroom
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ClassCapacity $capacity,
        private readonly Entitlements $entitlements,
    ) {}

    /**
     * @param  array{name: string, description?: string|null, grade_level?: string|null, timezone?: string|null}  $data
     */
    public function create(User $teacher, array $data): Classroom
    {
        $this->capacity->assertCanCreateClass($teacher);

        $classroom = new Classroom;
        $classroom->forceFill([
            'teacher_id' => $teacher->id,
            // Classes of school teachers belong to the school and use its plan.
            'school_id' => $this->entitlements->schoolOf($teacher)?->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'grade_level' => $data['grade_level'] ?? null,
            'timezone' => $data['timezone'] ?? $teacher->timezone,
            'join_code' => JoinCode::generate(),
        ])->save();

        $this->audit->record('class.created', $classroom, new: ['name' => $classroom->name], actor: $teacher);

        return $classroom;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $teacher, Classroom $classroom, array $data): void
    {
        $old = $classroom->only(array_keys($data));
        $classroom->fill($data)->save();

        $this->audit->record('class.updated', $classroom, old: $old, new: $data, actor: $teacher);
    }

    public function regenerateCode(User $teacher, Classroom $classroom): string
    {
        $classroom->forceFill(['join_code' => JoinCode::generate()])->save();
        $this->audit->record('class.join_code_regenerated', $classroom, actor: $teacher);

        return $classroom->join_code;
    }

    public function archive(User $teacher, Classroom $classroom, bool $archived = true): void
    {
        if (! $archived && $classroom->isArchived()) {
            $this->capacity->assertCanCreateClass($classroom->teacher, 'archived');
        }

        $classroom->forceFill(['archived_at' => $archived ? now() : null])->save();
        $this->audit->record($archived ? 'class.archived' : 'class.restored', $classroom, actor: $teacher);
    }
}
