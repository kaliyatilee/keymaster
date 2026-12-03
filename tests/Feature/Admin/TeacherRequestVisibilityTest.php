<?php

namespace Tests\Feature\Admin;

use App\Domain\Identity\Notifications\TeacherRequestReviewed;
use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Both sides can see where a teacher request stands: admins see a count in
 * the menu; applicants get a banner and an email.
 */
class TeacherRequestVisibilityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function registration(string $email): array
    {
        return [
            'name' => 'Grace Teacher',
            'username' => 'grace_t',
            'email' => $email,
            'date_of_birth' => now()->subYears(30)->toDateString(),
            'timezone' => 'Africa/Harare',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
            'wants_teacher_access' => '1',
        ];
    }

    public function test_adults_who_ask_become_teachers_when_they_verify_their_email()
    {
        $this->post(route('register.store'), $this->registration('grace@example.com'));

        $applicant = User::query()->where('username', 'grace_t')->firstOrFail();
        $this->assertFalse($applicant->hasRole(RoleName::Teacher));

        // As in the real flow: the address is marked verified, then the event fires.
        $applicant->markEmailAsVerified();
        event(new Verified($applicant));

        $this->assertTrue($applicant->fresh()->hasRole(RoleName::Teacher));
    }

    public function test_the_admin_menu_counts_waiting_requests()
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        User::factory()->count(2)->teacherRequested()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('navigation.2.title', 'Teacher requests')
                ->where('navigation.2.badge', 2));
    }

    public function test_the_applicant_sees_pending_then_approved()
    {
        Notification::fake();
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $applicant = User::factory()->teacherRequested()->create();

        $this->actingAs($applicant)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('auth.user.teacher_request', 'pending'));

        $this->actingAs($admin)->post(route('admin.teacher-requests.approve', $applicant))->assertRedirect();

        Notification::assertSentTo($applicant, TeacherRequestReviewed::class, fn ($n) => $n->approved);
        $this->actingAs($applicant->refresh())->get(route('teacher.dashboard'))
            ->assertInertia(fn ($page) => $page->where('auth.user.teacher_request', null));
    }

    public function test_the_applicant_is_told_about_a_decline()
    {
        Notification::fake();
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $applicant = User::factory()->teacherRequested()->create();

        $this->actingAs($admin)->post(route('admin.teacher-requests.reject', $applicant))->assertRedirect();

        $this->assertNotNull($applicant->refresh()->teacher_request_declined_at);
        Notification::assertSentTo($applicant, TeacherRequestReviewed::class, fn ($n) => ! $n->approved);
        $this->actingAs($applicant)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('auth.user.teacher_request', 'declined'));

        // The notice fades after 30 days.
        $this->travel(31)->days();
        $this->actingAs($applicant)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('auth.user.teacher_request', null));
    }
}
