<?php

namespace App\Models;

use App\Domain\Typing\Replay\TypingRules;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $class_id
 * @property int $created_by
 * @property string $title
 * @property string|null $instructions
 * @property int|null $lesson_id
 * @property int|null $text_passage_id
 * @property int|null $time_limit_seconds
 * @property int $target_wpm
 * @property string $min_accuracy
 * @property int|null $max_attempts
 * @property CarbonInterface $opens_at
 * @property CarbonInterface $due_at
 * @property bool $allow_late
 * @property string $status
 * @property-read Classroom $classroom
 * @property-read Lesson|null $lesson
 * @property-read TextPassage|null $passage
 */
class Assignment extends Model
{
    protected $guarded = ['id', 'class_id', 'created_by'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'instructions' => null,
        'lesson_id' => null,
        'text_passage_id' => null,
        'time_limit_seconds' => null,
        'target_wpm' => 0,
        'max_attempts' => null,
        'allow_late' => true,
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'due_at' => 'datetime',
            'allow_late' => 'boolean',
            'target_wpm' => 'integer',
            'max_attempts' => 'integer',
            'time_limit_seconds' => 'integer',
        ];
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return BelongsTo<TextPassage, $this> */
    public function passage(): BelongsTo
    {
        return $this->belongsTo(TextPassage::class, 'text_passage_id');
    }

    /** @return HasMany<AssignmentSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function minAccuracy(): float
    {
        return (float) $this->min_accuracy;
    }

    public function isOpenFor(CarbonInterface $at): bool
    {
        return $this->status === 'published'
            && $this->opens_at->lte($at)
            && ($at->lt($this->due_at) || $this->allow_late);
    }

    public function typingRules(): TypingRules
    {
        if ($this->lesson !== null && $this->time_limit_seconds === null) {
            return $this->lesson->typingRules();
        }

        return new TypingRules(
            backspace: $this->lesson !== null ? $this->lesson->backspace_mode : 'allowed',
            timeLimitMs: $this->time_limit_seconds !== null ? $this->time_limit_seconds * 1000 : null,
            allowPause: $this->time_limit_seconds === null,
        );
    }
}
