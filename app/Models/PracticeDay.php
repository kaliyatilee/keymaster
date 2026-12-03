<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per user per local day. Composite key (user_id, local_date), so
 * it is written with query-builder upserts rather than Eloquent saves.
 *
 * @property int $user_id
 * @property string $local_date
 * @property int $practice_ms
 * @property bool $qualified
 */
class PracticeDay extends Model
{
    public $incrementing = false;

    protected $primaryKey = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['practice_ms' => 'integer', 'qualified' => 'boolean'];
    }
}
