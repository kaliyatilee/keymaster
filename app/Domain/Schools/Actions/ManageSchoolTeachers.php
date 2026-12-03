<?php

namespace App\Domain\Schools\Actions;

use App\Domain\Admin\AuditLogger;
use App\Domain\Billing\Entitlements;
use App\Domain\Identity\Actions\AssignRole;
use App\Domain\Schools\Notifications\AddedToSchool;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\RoleName;
use App\Models\Classroom;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;
use App\Models\UserStatistic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * School administrators add and remove teachers. A new teacher gets an
 * account and an email with a link to choose their password (the link also
 * confirms their email address). An existing user is linked to the school.
 */
class ManageSchoolTeachers
{
    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly AssignRole $roles,
        private readonly AuditLogger $audit,
    ) {}

    public function add(School $school, User $admin, string $name, string $email): User
    {
        $email = Str::lower(trim($email));

        $teacher = DB::transaction(function () use ($school, $admin, $name, $email) {
            $this->assertRoomForTeacher($school);

            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                $this->assertCanJoin($existing, $school);
                $teacher = $existing;
                $isNew = false;
            } else {
                $teacher = $this->createAccount($school, $name, $email);
                $isNew = true;
            }

            $membership = SchoolUser::query()->where('school_id', $school->id)->where('user_id', $teacher->id)->first()
                ?? (new SchoolUser)->forceFill(['school_id' => $school->id, 'user_id' => $teacher->id]);
            $membership->forceFill(['role' => 'teacher', 'status' => 'active'])->save();

            $teacher->forceFill(['school_id' => $school->id])->save();
            $this->roles->handle($teacher, RoleName::Teacher, $admin);
            $this->audit->record('school.teacher_added', $school, new: ['user_id' => $teacher->id, 'new_account' => $isNew], actor: $admin);

            return $teacher;
        });

        $token = $teacher->wasRecentlyCreated ? Password::broker()->createToken($teacher) : null;
        $teacher->notify(new AddedToSchool($school, $admin, $token));

        return $teacher;
    }

    /**
     * Removes a teacher. Their classes in this school move to the school's
     * owner so students keep their teacher's work and the school keeps
     * its data.
     */
    public function remove(School $school, User $admin, User $teacher): void
    {
        if ($teacher->id === $school->owner_id) {
            throw ValidationException::withMessages(['teacher' => 'The school owner cannot be removed.']);
        }

        if ($teacher->id === $admin->id) {
            throw ValidationException::withMessages(['teacher' => 'You cannot remove yourself.']);
        }

        DB::transaction(function () use ($school, $admin, $teacher) {
            SchoolUser::query()->where('school_id', $school->id)->where('user_id', $teacher->id)
                ->update(['status' => 'removed', 'updated_at' => now()]);

            Classroom::query()->where('school_id', $school->id)->where('teacher_id', $teacher->id)
                ->update(['teacher_id' => $school->owner_id ?? $admin->id, 'updated_at' => now()]);

            if ($teacher->school_id === $school->id) {
                $teacher->forceFill(['school_id' => null])->save();
            }

            $this->audit->record('school.teacher_removed', $school, old: ['user_id' => $teacher->id], actor: $admin);
        });
    }

    private function assertRoomForTeacher(School $school): void
    {
        $limits = $this->entitlements->forSchool($school);
        $max = $limits->max('max_teachers');
        $count = SchoolUser::query()->where('school_id', $school->id)->where('status', 'active')->count();

        if ($max !== null && $count >= $max) {
            throw ValidationException::withMessages(['email' => "The {$limits->plan->name} plan allows {$max} teachers. Upgrade on the Billing page to add more."]);
        }
    }

    private function assertCanJoin(User $user, School $school): void
    {
        if ($user->account_type !== AccountType::Self || $user->isMinor() || $user->status !== AccountStatus::Active) {
            throw ValidationException::withMessages(['email' => 'That account cannot be added as a teacher.']);
        }

        $elsewhere = SchoolUser::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('school_id', '!=', $school->id)
            ->exists();

        if ($elsewhere) {
            throw ValidationException::withMessages(['email' => 'That teacher already belongs to another school.']);
        }
    }

    private function createAccount(School $school, string $name, string $email): User
    {
        $base = substr((string) preg_replace('/[^a-z0-9_]/', '', Str::lower(Str::before($email, '@'))), 0, 20) ?: 'teacher';

        do {
            $username = $base.random_int(100, 999);
        } while (User::withTrashed()->where('username', $username)->exists());

        $teacher = new User;
        $teacher->forceFill([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Str::password(32),
            'account_type' => AccountType::Self,
            'status' => AccountStatus::Active,
            'timezone' => $school->owner?->timezone ?? config('keymaster.default_timezone', 'UTC'),
        ])->save();

        $teacher->profile()->create(['display_name' => $name, 'show_on_leaderboards' => false]);
        (new UserStatistic)->forceFill(['user_id' => $teacher->id, 'level_id' => Level::forXp(0)?->id])->save();
        $this->roles->handle($teacher, RoleName::Student);

        return $teacher;
    }
}
