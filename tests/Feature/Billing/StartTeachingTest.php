<?php

namespace Tests\Feature\Billing;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartTeachingTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_adult_can_start_teaching_without_approval()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('classes'))
            ->assertInertia(fn ($page) => $page->where('canStartTeaching', true));

        $this->actingAs($user)->post(route('teaching.start'))->assertRedirect(route('teacher.classes'));

        $this->assertTrue($user->refresh()->hasRole(RoleName::Teacher));
        $this->assertDatabaseHas('audit_logs', ['action' => 'teacher.self_service', 'auditable_id' => $user->id]);
    }

    public function test_minors_and_school_accounts_cannot()
    {
        $minor = User::factory()->minor(15)->create();
        $managed = User::factory()->schoolManaged()->create();

        $this->actingAs($minor)->post(route('teaching.start'))->assertSessionHasErrors('teach');
        $this->actingAs($minor)->get(route('classes'))->assertInertia(fn ($page) => $page->where('canStartTeaching', false));

        $this->actingAs($managed)->post(route('teaching.start'))->assertSessionHasErrors('teach');

        $this->assertFalse($minor->refresh()->hasRole(RoleName::Teacher));
        $this->assertFalse($managed->refresh()->hasRole(RoleName::Teacher));
    }
}
