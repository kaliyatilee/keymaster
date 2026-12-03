<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Written only by App\Domain\Typing\Listeners\UpdateLessonProgress.
 *
 * @property int $id
 * @property int $user_id
 * @property int $lesson_id
 * @property string $status
 * @property string|null $best_net_wpm
 * @property string|null $best_accuracy
 * @property int $attempts_count
 * @property CarbonInterface|null $first_passed_at
 * @property CarbonInterface|null $last_attempt_at
 */
class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'not_started',
        'best_net_wpm' => null,
        'best_accuracy' => null,
        'attempts_count' => 0,
        'first_passed_at' => null,
        'last_attempt_at' => null,
    ];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'first_passed_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'attempts_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isPassed(): bool
    {
        return $this->status === 'passed';
    }
}
