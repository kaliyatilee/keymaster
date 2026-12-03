<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A teacher's class ("class" is a reserved word in PHP).
 *
 * @property int $id
 * @property int|null $school_id
 * @property int $teacher_id
 * @property string $name
 * @property string|null $description
 * @property string|null $grade_level
 * @property string $join_code
 * @property bool $join_enabled
 * @property CarbonInterface|null $join_code_expires_at
 * @property string $timezone
 * @property CarbonInterface|null $archived_at
 * @property CarbonInterface|null $created_at
 * @property-read User $teacher
 */
class Classroom extends Model
{
    use SoftDeletes;

    protected $table = 'classes';

    protected $guarded = ['id', 'teacher_id', 'join_code'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'school_id' => null,
        'description' => null,
        'grade_level' => null,
        'join_enabled' => true,
        'join_code_expires_at' => null,
        'timezone' => 'UTC',
        'archived_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'join_enabled' => 'boolean',
            'join_code_expires_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return HasMany<ClassMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_members', 'class_id', 'user_id')
            ->wherePivot('role', 'student')
            ->wherePivot('status', 'active')
            ->withPivot('joined_at');
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'class_id');
    }

    /** @return HasMany<Competition, $this> */
    public function competitions(): HasMany
    {
        return $this->hasMany(Competition::class, 'class_id');
    }

    /** @return HasMany<Announcement, $this> */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'class_id');
    }

    /**
     * Classes a teacher owns or co-teaches.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTaughtBy(Builder $query, User $user): void
    {
        $query->where(function (Builder $q) use ($user) {
            $q->where('teacher_id', $user->id)
                ->orWhereHas('members', fn (Builder $m) => $m
                    ->where('user_id', $user->id)
                    ->where('role', 'co_teacher')
                    ->where('status', 'active'));
        });
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->teacher_id === $user->id
            || $this->members()->where('user_id', $user->id)->where('role', 'co_teacher')->where('status', 'active')->exists();
    }

    public function hasStudent(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->where('role', 'student')->where('status', 'active')->exists();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function acceptsJoins(): bool
    {
        return $this->join_enabled
            && ! $this->isArchived()
            && ($this->join_code_expires_at === null || $this->join_code_expires_at->isFuture());
    }
}
