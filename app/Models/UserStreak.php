<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $user_id
 * @property int $current_length
 * @property int $longest_length
 * @property CarbonInterface|null $last_practice_date
 * @property CarbonInterface|null $current_started_on
 */
class UserStreak extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'current_length' => 0,
        'longest_length' => 0,
        'last_practice_date' => null,
        'current_started_on' => null,
    ];

    protected function casts(): array
    {
        return [
            'current_length' => 'integer',
            'longest_length' => 'integer',
            'last_practice_date' => 'date',
            'current_started_on' => 'date',
        ];
    }

    /**
     * The streak still counts if the learner practised today or yesterday
     * in their own timezone.
     */
    public function activeLength(string $timezone): int
    {
        if ($this->last_practice_date === null) {
            return 0;
        }

        $yesterday = now($timezone)->subDay()->toDateString();

        return $this->last_practice_date->toDateString() >= $yesterday ? $this->current_length : 0;
    }
}
