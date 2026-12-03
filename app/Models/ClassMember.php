<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $class_id
 * @property int $user_id
 * @property string $role
 * @property string $status
 * @property CarbonInterface $joined_at
 * @property CarbonInterface|null $removed_at
 * @property-read User $user
 * @property-read Classroom $classroom
 */
class ClassMember extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['role' => 'student', 'status' => 'active', 'removed_at' => null];

    protected function casts(): array
    {
        return ['joined_at' => 'datetime', 'removed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }
}
