<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only XP ledger. Write through App\Domain\Gamification\XpLedger.
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount
 * @property string $rule_key
 * @property string|null $source_type
 * @property int|null $source_id
 * @property string $idempotency_key
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class XpTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'created_at' => 'datetime'];
    }
}
