<?php

namespace Database\Seeders;

use App\Domain\Billing\SubscriptionManager;
use App\Domain\Classrooms\Actions\ManageClassroom;
use App\Domain\Classrooms\Actions\ManageMembership;
use App\Enums\RoleName;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts for local development only. Never runs in production.
 * All passwords are "password". Includes a demo class taught by mr_tendai
 * with sam_types enrolled.
 */
class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        User::factory()->withRole(RoleName::Admin)->create([
            'name' => 'Ada Admin', 'username' => 'ada_admin', 'email' => 'admin@keymaster.test',
        ]);

        $teacher = User::factory()->withRole(RoleName::Teacher)->create([
            'name' => 'Tendai Teacher', 'username' => 'mr_tendai', 'email' => 'teacher@keymaster.test',
        ]);

        $student = User::factory()->create([
            'name' => 'Sam Student', 'username' => 'sam_types', 'email' => 'student@keymaster.test',
        ]);

        // A demo school (Standard plan for a year) run by mr_tendai, with a
        // class that Sam is in. The join code is shown on the class page.
        $school = new School;
        $school->forceFill(['owner_id' => $teacher->id, 'name' => 'Harare Demo School', 'country' => 'ZW', 'city' => 'Harare', 'contact_email' => $teacher->email, 'status' => 'active'])->save();
        (new SchoolUser)->forceFill(['school_id' => $school->id, 'user_id' => $teacher->id, 'role' => 'admin', 'status' => 'active'])->save();
        $teacher->forceFill(['school_id' => $school->id])->save();
        app(SubscriptionManager::class)->extend(Plan::query()->where('key', 'school_standard')->firstOrFail(), 12, school: $school);

        $classroom = app(ManageClassroom::class)->create($teacher, ['name' => 'Grade 6 Keyboarding', 'grade_level' => 'Grade 6']);
        app(ManageMembership::class)->add($classroom, $student, $teacher);

        User::factory()->teacherRequested()->create([
            'name' => 'Rudo Applicant', 'username' => 'rudo_m', 'email' => 'applicant@keymaster.test',
        ]);

        User::factory()->pendingConsent('parent@keymaster.test')->create([
            'name' => 'Kid Learner', 'username' => 'kid_learner', 'email' => 'kid@keymaster.test',
        ]);
    }
}
