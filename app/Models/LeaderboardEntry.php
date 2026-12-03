<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's best result on one board for one period. Written only by
 * App\Domain\Leaderboards\LeaderboardWriter.
 *
 * @property int $id
 * @property int $leaderboard_id
 * @property int $scope_id
 * @property string $period_key
 * @property int $user_id
 * @property string $score
 * @property string $accuracy
 * @property CarbonInterface $achieved_at
 * @property int $typing_attempt_id
 * @property-read User $user
 */
class LeaderboardEntry extends Model
{
    protected $guarded = ['*'];

    /** Millisecond precision for the "who got there first" tie-break. */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected function casts(): array
    {
        return ['achieved_at' => 'datetime', 'scope_id' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
