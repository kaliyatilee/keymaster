<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $description
 * @property int $xp_amount
 * @property int|null $daily_cap
 * @property bool $is_active
 */
#[Fillable(['key', 'description', 'xp_amount', 'daily_cap', 'is_active'])]
class XpRule extends Model
{
    protected function casts(): array
    {
        return ['xp_amount' => 'integer', 'daily_cap' => 'integer', 'is_active' => 'boolean'];
    }
}
