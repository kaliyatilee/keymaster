<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per student per assignment, kept up to date by
 * App\Domain\Classrooms\Listeners\UpdateAssignmentSubmission.
 *
 * @property int $id
 * @property int $assignment_id
 * @property int $user_id
 * @property int|null $best_typing_attempt_id
 * @property int $attempts_count
 * @property string|null $best_net_wpm
 * @property string|null $best_accuracy
 * @property string $status
 * @property CarbonInterface|null $met_target_at
 * @property CarbonInterface|null $first_submitted_at
 * @property CarbonInterface|null $last_submitted_at
 * @property-read User $user
 */
class AssignmentSubmission extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'best_typing_attempt_id' => null,
        'attempts_count' => 0,
        'best_net_wpm' => null,
        'best_accuracy' => null,
        'status' => 'attempted',
        'met_target_at' => null,
        'first_submitted_at' => null,
        'last_submitted_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'attempts_count' => 'integer',
            'met_target_at' => 'datetime',
            'first_submitted_at' => 'datetime',
            'last_submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
