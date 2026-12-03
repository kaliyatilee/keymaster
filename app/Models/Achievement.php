<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Achievements are data: `criteria` holds a type the evaluator knows and
 * its thresholds, e.g. {"type":"net_wpm_reached","wpm":20,"min_accuracy":80}.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $description
 * @property string $icon
 * @property array<string, mixed> $criteria
 * @property int $xp_reward
 * @property bool $is_secret
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['key', 'name', 'description', 'icon', 'criteria', 'xp_reward', 'is_secret', 'is_active', 'sort_order'])]
class Achievement extends Model
{
    protected function casts(): array
    {
        return [
            'criteria' => 'array',
            'xp_reward' => 'integer',
            'is_secret' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
