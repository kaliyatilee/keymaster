<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Reusable text for typing tests, challenges, assignments and custom text.
 *
 * @property int $id
 * @property string $source
 * @property int|null $owner_id
 * @property string|null $title
 * @property string $language
 * @property string $body
 * @property int $char_count
 * @property string $checksum
 * @property string $status
 */
#[Fillable(['source', 'owner_id', 'title', 'language', 'body', 'char_count', 'checksum', 'status'])]
class TextPassage extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'owner_id' => null,
        'title' => null,
        'language' => 'en',
        'status' => 'active',
    ];
}
