<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $title
 * @property string $scope
 * @property string $period
 * @property string $metric
 * @property string $min_accuracy
 * @property list<string> $eligible_contexts
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['key', 'title', 'scope', 'period', 'metric', 'min_accuracy', 'eligible_contexts', 'is_active', 'sort_order'])]
class Leaderboard extends Model
{
    protected function casts(): array
    {
        return ['eligible_contexts' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
