<?php

namespace App\Models;

use App\Domain\Typing\Replay\TypingRules;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $course_id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property string|null $instructions
 * @property string $practice_mode
 * @property int $difficulty
 * @property int $estimated_minutes
 * @property string $passing_accuracy
 * @property int $target_wpm
 * @property int $xp_reward
 * @property string $backspace_mode
 * @property int|null $time_limit_seconds
 * @property int $sort_order
 * @property string $status
 * @property CarbonInterface|null $published_at
 * @property-read Course $course
 * @property-read LessonContent|null $currentContent
 */
#[Fillable([
    'course_id', 'slug', 'title', 'description', 'instructions', 'practice_mode', 'difficulty',
    'estimated_minutes', 'passing_accuracy', 'target_wpm', 'xp_reward', 'backspace_mode',
    'time_limit_seconds', 'sort_order', 'status', 'published_at',
])]
class Lesson extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'difficulty' => 'integer',
            'target_wpm' => 'integer',
            'xp_reward' => 'integer',
            'time_limit_seconds' => 'integer',
            'sort_order' => 'integer',
            'estimated_minutes' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<LessonContent, $this> */
    public function contents(): HasMany
    {
        return $this->hasMany(LessonContent::class);
    }

    /** @return HasOne<LessonContent, $this> */
    public function currentContent(): HasOne
    {
        return $this->hasOne(LessonContent::class)->where('is_current', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), 'published');
    }

    public function typingRules(): TypingRules
    {
        return new TypingRules(
            backspace: $this->backspace_mode,
            timeLimitMs: $this->time_limit_seconds !== null ? $this->time_limit_seconds * 1000 : null,
            allowPause: $this->time_limit_seconds === null,
        );
    }

    public function passingAccuracy(): float
    {
        return (float) $this->passing_accuracy;
    }
}
