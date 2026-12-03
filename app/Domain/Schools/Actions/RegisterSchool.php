<?php

namespace App\Domain\Schools\Actions;

use App\Domain\Admin\AuditLogger;
use App\Domain\Identity\Actions\AssignRole;
use App\Domain\Identity\Actions\RegisterUser;
use App\Enums\RoleName;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A school signs up itself: the person registering becomes its first
 * administrator and a teacher. The school is active straight away; the
 * administrator still has to verify their email before using the
 * teacher area (the "verified" middleware).
 */
class RegisterSchool
{
    public function __construct(
        private readonly RegisterUser $registerUser,
        private readonly AssignRole $roles,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{school_name: string, country: string, city?: string|null, phone?: string|null, name: string, username: string, email: string, password: string, date_of_birth: string, timezone?: string|null}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $admin = $this->registerUser->handle([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'date_of_birth' => $data['date_of_birth'],
                'timezone' => $data['timezone'] ?? null,
            ]);

            $school = new School;
            $school->forceFill([
                'owner_id' => $admin->id,
                'name' => $data['school_name'],
                'country' => strtoupper($data['country']),
                'city' => $data['city'] ?? null,
                'phone' => $data['phone'] ?? null,
                'contact_email' => $data['email'],
                'status' => 'active',
            ])->save();

            (new SchoolUser)->forceFill([
                'school_id' => $school->id,
                'user_id' => $admin->id,
                'role' => 'admin',
                'status' => 'active',
            ])->save();

            $admin->forceFill(['school_id' => $school->id])->save();
            $this->roles->handle($admin, RoleName::Teacher);
            $this->audit->record('school.registered', $school, new: ['name' => $school->name], actor: $admin);

            return $admin;
        });
    }
}
