<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Compressed keystroke log, kept 90 days for audit and replay.
 *
 * @property int $attempt_id
 * @property string $log_gz
 */
class TypingAttemptLog extends Model
{
    protected $primaryKey = 'attempt_id';

    public $incrementing = false;

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    /**
     * @return list<array<int, mixed>>
     */
    public function events(): array
    {
        $json = gzdecode($this->log_gz);

        if ($json === false) {
            return [];
        }

        /** @var list<array<int, mixed>> $events */
        $events = json_decode($json, true, 4, JSON_THROW_ON_ERROR);

        return $events;
    }
}
