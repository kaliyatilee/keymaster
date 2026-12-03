<?php

namespace App\Models;

use App\Domain\Typing\Replay\TypingRules;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Everyone taking part types the same passage under the same rules.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property string $category
 * @property int $difficulty
 * @property int $text_passage_id
 * @property int $duration_seconds
 * @property string $min_accuracy
 * @property int $xp_reward
 * @property CarbonInterface $active_from
 * @property CarbonInterface $expires_at
 * @property string $status
 * @property-read TextPassage $passage
 */
class Challenge extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['description' => null, 'status' => 'active'];

    protected function casts(): array
    {
        return [
            'active_from' => 'datetime',
            'expires_at' => 'datetime',
            'duration_seconds' => 'integer',
            'xp_reward' => 'integer',
            'difficulty' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<TextPassage, $this> */
    public function passage(): BelongsTo
    {
        return $this->belongsTo(TextPassage::class, 'text_passage_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'active')
            ->where('active_from', '<=', now())
            ->where('expires_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->status === 'active' && $this->active_from->lte(now()) && $this->expires_at->isFuture();
    }

    public function typingRules(): TypingRules
    {
        return new TypingRules('allowed', $this->duration_seconds * 1000, false);
    }

    public function minAccuracy(): float
    {
        return (float) $this->min_accuracy;
    }
}
