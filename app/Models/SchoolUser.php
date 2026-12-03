<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property string $role
 * @property string $status
 * @property-read School $school
 * @property-read User $user
 */
class SchoolUser extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['role' => 'teacher', 'status' => 'active'];

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
