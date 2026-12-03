<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $challenge_id
 * @property int $user_id
 * @property int $typing_attempt_id
 * @property bool $qualified
 */
class ChallengeAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['qualified' => 'boolean'];
    }
}
