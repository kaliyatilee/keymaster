<?php

namespace App\Models;

use App\Domain\Typing\Replay\TypingRules;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class competition: during the window every student types the same
 * passage; the best verified result ranks.
 *
 * @property int $id
 * @property int $class_id
 * @property int $created_by
 * @property string $title
 * @property string|null $description
 * @property string $format
 * @property int $text_passage_id
 * @property int $duration_seconds
 * @property string $min_accuracy
 * @property CarbonInterface $starts_at
 * @property CarbonInterface $ends_at
 * @property string $status
 * @property CarbonInterface|null $finished_at
 * @property-read Classroom $classroom
 * @property-read TextPassage $passage
 */
class Competition extends Model
{
    protected $guarded = ['id', 'class_id', 'created_by'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'description' => null,
        'format' => 'best_in_window',
        'status' => 'scheduled',
        'finished_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    /** @return BelongsTo<TextPassage, $this> */
    public function passage(): BelongsTo
    {
        return $this->belongsTo(TextPassage::class, 'text_passage_id');
    }

    /** @return HasMany<CompetitionParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(CompetitionParticipant::class);
    }

    public function isLive(): bool
    {
        return $this->status === 'scheduled' && $this->starts_at->lte(now()) && $this->ends_at->isFuture();
    }

    public function phase(): string
    {
        return match (true) {
            $this->status === 'cancelled' => 'cancelled',
            $this->status === 'finished' || $this->ends_at->lte(now()) => 'finished',
            $this->starts_at->isFuture() => 'upcoming',
            default => 'live',
        };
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
