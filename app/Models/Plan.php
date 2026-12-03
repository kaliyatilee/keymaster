<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $audience
 * @property string|null $description
 * @property array<string, int|bool|null> $limits
 * @property bool $is_free
 * @property bool $is_active
 * @property int $sort_order
 */
class Plan extends Model
{
    public const FREE_INDIVIDUAL = 'free';

    public const FREE_SCHOOL = 'school_free';

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['description' => null, 'is_free' => false, 'is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['limits' => 'array', 'is_free' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return HasMany<PlanPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    public static function freeFor(string $audience): self
    {
        return self::query()
            ->where('key', $audience === 'school' ? self::FREE_SCHOOL : self::FREE_INDIVIDUAL)
            ->firstOrFail();
    }
}
