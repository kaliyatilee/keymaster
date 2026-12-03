<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $competition_id
 * @property int $user_id
 * @property int|null $best_typing_attempt_id
 * @property string|null $score
 * @property string|null $accuracy
 * @property CarbonInterface|null $achieved_at
 * @property int $attempts_count
 * @property int|null $final_rank
 * @property-read User $user
 */
class CompetitionParticipant extends Model
{
    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.v';

    /** @var array<string, mixed> */
    protected $attributes = [
        'best_typing_attempt_id' => null,
        'score' => null,
        'accuracy' => null,
        'achieved_at' => null,
        'attempts_count' => 0,
        'final_rank' => null,
    ];

    protected function casts(): array
    {
        return ['achieved_at' => 'datetime', 'attempts_count' => 'integer', 'final_rank' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
