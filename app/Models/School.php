<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property string $name
 * @property string|null $country
 * @property string|null $city
 * @property string|null $contact_email
 * @property string|null $phone
 * @property string $status
 * @property CarbonInterface|null $created_at
 * @property-read User|null $owner
 */
class School extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'owner_id', 'status', 'consent_agreement_at'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'owner_id' => null,
        'country' => null,
        'city' => null,
        'contact_email' => null,
        'phone' => null,
        'consent_agreement_at' => null,
        'status' => 'active',
    ];

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<SchoolUser, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(SchoolUser::class);
    }

    /**
     * Active teachers, including the school's administrators.
     *
     * @return BelongsToMany<User, $this>
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'school_users')
            ->wherePivot('status', 'active')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** @return HasMany<Classroom, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isAdmin(User $user): bool
    {
        return $this->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->exists();
    }

    /** Distinct active students across the school's live classes. */
    public function studentCount(): int
    {
        return (int) ClassMember::query()
            ->join('classes', 'classes.id', '=', 'class_members.class_id')
            ->where('classes.school_id', $this->id)
            ->whereNull('classes.deleted_at')
            ->whereNull('classes.archived_at')
            ->where('class_members.role', 'student')
            ->where('class_members.status', 'active')
            ->distinct()
            ->count('class_members.user_id');
    }
}
