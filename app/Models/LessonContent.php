<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A version of a lesson's text. Never edited in place: publishing a change
 * creates a new version so past attempts keep pointing at what was typed.
 *
 * @property int $id
 * @property int $lesson_id
 * @property int $version
 * @property string $body
 * @property int $char_count
 * @property string $checksum
 * @property bool $is_current
 */
class LessonContent extends Model
{
    protected $table = 'lesson_content';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean', 'version' => 'integer', 'char_count' => 'integer'];
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
