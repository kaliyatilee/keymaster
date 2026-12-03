<?php

namespace Tests\Feature\Typing;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\CourseCatalogSeeder;

class TypingPagesTest extends TypingTestCase
{
    public function test_practice_hub_and_mode_pages_render()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('practice'))
            ->assertInertia(fn ($page) => $page->component('practice/index')->has('modes', 8));
        $this->actingAs($user)->get(route('practice.mode', 'home_row'))
            ->assertInertia(fn ($page) => $page->component('practice/session')->where('request.mode', 'home_row'));
        $this->actingAs($user)->get(route('practice.test', 60))->assertOk();
        $this->actingAs($user)->get(route('practice.custom'))->assertOk();
        $this->actingAs($user)->get(route('practice.mode', 'nonsense'))->assertNotFound();
        $this->actingAs($user)->get(route('practice.test', 45))->assertNotFound();
    }

    public function test_public_course_pages_list_the_curriculum()
    {
        $this->get(route('pages.courses'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('courses/index')
                ->has('courses', 4)
                ->where('courses.0.slug', 'keyboard-fundamentals')
                ->where('courses.0.lessonsPassed', null));

        $this->get(route('courses.show', 'advanced-typing'))
            ->assertInertia(fn ($page) => $page->component('courses/show')->has('lessons', 6)->where('signedIn', false));
    }

    public function test_lessons_require_sign_in_and_must_belong_to_the_course()
    {
        $this->get(route('lessons.show', ['keyboard-fundamentals', 'meet-the-home-row']))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('lessons.show', ['keyboard-fundamentals', 'meet-the-home-row']))
            ->assertInertia(fn ($page) => $page->component('lessons/show')->where('lesson.slug', 'meet-the-home-row'));

        // A real lesson slug under the wrong course is not found.
        $this->actingAs($user)->get(route('lessons.show', ['advanced-typing', 'meet-the-home-row']))->assertNotFound();
    }

    public function test_the_public_typing_test_works_for_guests_without_saving()
    {
        $this->get(route('pages.typing-test', ['duration' => 30]))
            ->assertInertia(fn ($page) => $page
                ->component('public/typing-test')
                ->where('duration', 30)
                ->where('canSave', false)
                ->whereType('guestText', 'string'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('pages.typing-test'))
            ->assertInertia(fn ($page) => $page->where('canSave', true)->where('guestText', null));
    }

    public function test_history_and_dashboard_show_saved_attempts()
    {
        $user = User::factory()->create();
        $session = $this->startSession($user, ['type' => 'practice', 'mode' => 'numbers']);
        $this->submit($user, $session['id'], $this->typeLog($session['text']));

        $this->actingAs($user)->get(route('history'))
            ->assertInertia(fn ($page) => $page->component('history/index')->has('attempts.data', 1)->where('attempts.data.0.label', 'Numbers'));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->has('recentAttempts', 1)
                ->where('nextLesson.title', 'Meet the home row')
                ->where('stats.attempts', 1));
    }

    public function test_history_only_shows_the_users_own_attempts()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $session = $this->startSession($other, ['type' => 'practice', 'mode' => 'words']);
        $this->submit($other, $session['id'], $this->typeLog($session['text']));

        $this->actingAs($user)->get(route('history'))
            ->assertInertia(fn ($page) => $page->has('attempts.data', 0));
    }

    public function test_the_catalog_seeder_is_idempotent_and_versions_changed_text()
    {
        (new CourseCatalogSeeder)->run();

        $this->assertSame(4, Course::query()->count());
        $this->assertSame(24, Lesson::query()->count());

        $lesson = Lesson::query()->where('slug', 'meet-the-home-row')->firstOrFail();
        $this->assertSame(1, $lesson->contents()->count());

        $lesson->currentContent->forceFill(['checksum' => str_repeat('0', 64)])->save();
        (new CourseCatalogSeeder)->run();

        $this->assertSame(2, $lesson->contents()->count());
        $this->assertSame(2, $lesson->currentContent()->firstOrFail()->version);
    }
}
