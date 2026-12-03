<?php

namespace App\Domain\Classrooms\Actions;

use App\Domain\Admin\AuditLogger;
use App\Domain\Billing\ClassCapacity;
use App\Domain\Identity\Actions\AssignRole;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\RoleName;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Level;
use App\Models\User;
use App\Models\UserStatistic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates school-managed student accounts: no email, a generated username
 * and a one-time password the student must change after first sign-in.
 * The teacher confirms their school has the consent needed.
 */
class CreateManagedStudents
{
    private const WORDS = [
        'apple', 'river', 'tiger', 'cloud', 'maple', 'ocean', 'pencil', 'rocket', 'sunny', 'zebra',
        'garden', 'violet', 'planet', 'falcon', 'meadow', 'harbor', 'cactus', 'lemon', 'piano', 'comet',
    ];

    public function __construct(
        private readonly AssignRole $roles,
        private readonly AuditLogger $audit,
        private readonly ClassCapacity $capacity,
    ) {}

    /**
     * Each entry is a name, or a name with a preferred username that the
     * caller has already validated (spreadsheet imports).
     *
     * @param  list<string|array{name: string, username?: string|null}>  $students
     * @return list<array{name: string, username: string, password: string}>
     */
    public function handle(User $teacher, Classroom $classroom, array $students, string $errorField = 'names'): array
    {
        $this->capacity->assertCanCreateManagedAccounts($classroom, $errorField);
        $this->capacity->assertCanAddStudents($classroom, count($students), $errorField);

        return DB::transaction(function () use ($teacher, $classroom, $students) {
            $cards = [];

            foreach ($students as $student) {
                $name = is_string($student) ? $student : $student['name'];
                $preferred = is_string($student) ? null : ($student['username'] ?? null);
                $password = $this->temporaryPassword();
                $username = $preferred !== null && $preferred !== '' && ! User::withTrashed()->where('username', $preferred)->exists()
                    ? $preferred
                    : $this->username($name);

                $user = new User;
                $user->forceFill([
                    'name' => $name,
                    'username' => $username,
                    'email' => null,
                    'password' => $password,
                    'account_type' => AccountType::SchoolManaged,
                    'school_id' => $classroom->school_id,
                    'status' => AccountStatus::Active,
                    'timezone' => $classroom->timezone,
                    'password_change_required' => true,
                ])->save();

                $user->profile()->create([
                    'display_name' => Str::of($name)->explode(' ')->first() ?: $name,
                    'is_public' => false,
                    'show_on_leaderboards' => false,
                ]);

                (new UserStatistic)->forceFill([
                    'user_id' => $user->id,
                    'level_id' => Level::forXp(0)?->id,
                ])->save();

                $this->roles->handle($user, RoleName::Student);

                (new ClassMember)->forceFill([
                    'class_id' => $classroom->id,
                    'user_id' => $user->id,
                    'role' => 'student',
                    'status' => 'active',
                    'joined_at' => now(),
                ])->save();

                $cards[] = ['name' => $name, 'username' => $username, 'password' => $password];
            }

            $this->audit->record('class.managed_students_created', $classroom, new: ['count' => count($cards)], actor: $teacher);

            return $cards;
        });
    }

    public function resetPassword(User $teacher, User $student): string
    {
        $password = $this->temporaryPassword();

        $student->forceFill(['password' => $password, 'password_change_required' => true])->save();
        $this->audit->record('student.password_reset', $student, actor: $teacher);

        return $password;
    }

    /** e.g. "tiger-4821-maple": easy to read off a card and type. */
    private function temporaryPassword(): string
    {
        return self::WORDS[random_int(0, count(self::WORDS) - 1)]
            .'-'.random_int(1000, 9999).'-'
            .self::WORDS[random_int(0, count(self::WORDS) - 1)];
    }

    /** First name in lowercase letters plus four digits, e.g. "amara4821". */
    private function username(string $name): string
    {
        $base = Str::of(Str::ascii($name))->lower()->explode(' ')->first() ?? '';
        $base = substr((string) preg_replace('/[^a-z]/', '', $base), 0, 20) ?: 'student';

        do {
            $username = $base.random_int(1000, 9999);
        } while (User::withTrashed()->where('username', $username)->exists());

        return $username;
    }
}
