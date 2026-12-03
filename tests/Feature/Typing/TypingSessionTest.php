<?php

namespace Tests\Feature\Typing;

use App\Models\Lesson;
use App\Models\TypingSession;
use App\Models\User;

class TypingSessionTest extends TypingTestCase
{
    public function test_every_practice_mode_issues_server_generated_text()
    {
        $user = User::factory()->create();

        foreach (['home_row', 'top_row', 'bottom_row', 'words', 'sentences', 'paragraphs', 'numbers', 'punctuation'] as $mode) {
            $session = $this->startSession($user, ['type' => 'practice', 'mode' => $mode]);

            $this->assertNotSame('', $session['text'], $mode);
            $this->assertSame(['backspace' => 'allowed', 'timeLimitMs' => null, 'allowPause' => true], $session['rules']);
        }

        $stored = TypingSession::query()->where('mode', 'home_row')->firstOrFail();
        $this->assertMatchesRegularExpression('/^[asdfghjkl ]+$/', $stored->content_body);
        $this->assertSame(hash('sha256', $stored->content_body), $stored->content_checksum);
    }

    public function test_timed_tests_get_enough_text_and_a_time_limit()
    {
        $user = User::factory()->create();

        $session = $this->startSession($user, ['type' => 'test', 'duration' => 60]);

        $this->assertSame(60000, $session['rules']['timeLimitMs']);
        $this->assertFalse($session['rules']['allowPause']);
        $this->assertGreaterThanOrEqual(1000, mb_strlen($session['text']));
    }

    public function test_unsupported_durations_and_modes_are_rejected()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('typing-sessions.store'), ['type' => 'test', 'duration' => 45])
            ->assertJsonValidationErrors('duration');
        $this->actingAs($user)->postJson(route('typing-sessions.store'), ['type' => 'practice', 'mode' => 'hacking'])
            ->assertJsonValidationErrors('mode');
    }

    public function test_lesson_sessions_use_the_lessons_current_text_and_rules()
    {
        $user = User::factory()->create();
        $lesson = Lesson::query()->where('slug', 'accuracy-challenge')->firstOrFail();

        $session = $this->startSession($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);

        $this->assertSame($lesson->currentContent->body, $session['text']);
        $this->assertSame('blocked', $session['rules']['backspace']);
    }

    public function test_unpublished_lessons_cannot_be_started()
    {
        $user = User::factory()->create();
        $lesson = Lesson::query()->firstOrFail();
        $lesson->update(['status' => 'draft']);

        $this->actingAs($user)->postJson(route('typing-sessions.store'), ['type' => 'lesson', 'lesson_id' => $lesson->id])
            ->assertNotFound();
    }

    public function test_custom_text_is_normalised_and_stored_for_the_owner()
    {
        $user = User::factory()->create();

        $session = $this->startSession($user, ['type' => 'custom', 'text' => "  My  speech\u{2019}s opening line, typed twice.  "]);

        $this->assertSame("My speech's opening line, typed twice.", $session['text']);
        $this->assertDatabaseHas('text_passages', ['source' => 'user', 'owner_id' => $user->id]);

        $this->actingAs($user)->postJson(route('typing-sessions.store'), ['type' => 'custom', 'text' => 'too short'])
            ->assertJsonValidationErrors('text');
    }

    public function test_guests_and_pending_children_cannot_start_saved_sessions()
    {
        $this->postJson(route('typing-sessions.store'), ['type' => 'practice', 'mode' => 'words'])->assertUnauthorized();

        $child = User::factory()->pendingConsent()->create();

        $this->actingAs($child)->postJson(route('typing-sessions.store'), ['type' => 'practice', 'mode' => 'words'])
            ->assertForbidden();
    }
}
