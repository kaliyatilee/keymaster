<?php

namespace Tests\Feature\Typing;

use App\Models\Lesson;
use App\Models\TypingAttempt;
use App\Models\TypingSession;
use App\Models\User;

class SubmitAttemptTest extends TypingTestCase
{
    public function test_a_genuine_attempt_is_scored_by_the_server_and_stored()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);
        $events = $this->typeLog($session['text'], mistakes: [3]);

        $response = $this->submit($user, $session['id'], $events, [
            // Values a cheater might send are ignored entirely.
            'netWpm' => 999,
            'accuracy' => 100,
        ])->assertOk()->assertJsonPath('status', 'recorded');

        $attempt = TypingAttempt::query()->sole();
        $length = mb_strlen($session['text']);

        $this->assertSame($length, $attempt->chars_typed);
        $this->assertSame($length - 1, $attempt->chars_correct);
        $this->assertSame(1, $attempt->chars_incorrect);
        $this->assertTrue($attempt->completed);
        $this->assertSame('valid', $attempt->validation_status);
        $this->assertLessThan(150, (float) $attempt->net_wpm);
        $this->assertSame((float) $attempt->net_wpm, $response->json('attempt.netWpm'));
        $this->assertSame($events, $attempt->log->events());
        $this->assertNotNull(TypingSession::query()->find($session['id'])->consumed_at);
    }

    public function test_spaces_and_line_breaks_in_logs_reach_the_server_intact()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'custom', 'text' => "Line one has spaces.\nLine two follows here."]);

        $this->submit($user, $session['id'], $this->typeLog($session['text']))
            ->assertOk()
            ->assertJsonPath('attempt.charsIncorrect', 0)
            ->assertJsonPath('attempt.accuracy', 100);
    }

    public function test_statistics_update_after_a_completed_valid_attempt()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'sentences']);

        $this->submit($user, $session['id'], $this->typeLog($session['text']))->assertOk();

        $stats = $user->statistics()->firstOrFail();
        $attempt = TypingAttempt::query()->sole();

        $this->assertSame(1, $stats->attempts_count);
        $this->assertSame((float) $attempt->net_wpm, (float) $stats->best_net_wpm);
        $this->assertSame($attempt->elapsed_ms, (int) $stats->total_practice_ms);
        $this->assertSame(100.0, $stats->averageAccuracy());
    }

    public function test_a_session_can_only_be_submitted_once()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);
        $events = $this->typeLog($session['text']);

        $this->submit($user, $session['id'], $events)->assertOk();
        $this->submit($user, $session['id'], $events)->assertStatus(409);

        $this->assertSame(1, TypingAttempt::query()->count());
    }

    public function test_learners_cannot_submit_someone_elses_session()
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $session = $this->startTyping($owner, ['type' => 'practice', 'mode' => 'words']);

        $this->submit($other, $session['id'], $this->typeLog($session['text']))->assertForbidden();
        $this->assertSame(0, TypingAttempt::query()->count());
    }

    public function test_expired_sessions_are_refused()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);

        $this->travel(2)->hours();

        $this->submit($user, $session['id'], $this->typeLog($session['text']))->assertStatus(410);
    }

    public function test_a_log_claiming_more_time_than_the_session_existed_is_rejected()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);
        $events = $this->typeLog($session['text']);

        // Submit immediately: the log claims ~50 seconds of typing.
        $this->actingAs($user)
            ->postJson(route('typing-sessions.attempt', $session['id']), ['events' => $events])
            ->assertStatus(422)
            ->assertJsonPath('flags.0', 'log_longer_than_session');

        $this->assertSame(0, TypingAttempt::query()->count());
        // The session is used up, so it cannot be retried with a doctored log.
        $this->submit($user, $session['id'], $events)->assertStatus(409);
    }

    public function test_malformed_logs_are_rejected()
    {
        $user = User::factory()->create();

        foreach ([
            [[0, 'c', 'a'], [500, 'c', 'b'], [100, 'c', 'c']], // time goes backwards
            [[0, 'c', 'pasted text']],                         // paste
            [[0, 'z']],                                        // unknown kind
            [['soon', 'c', 'a']],                              // non-integer time
        ] as $events) {
            $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);

            $this->submit($user, $session['id'], $events)->assertStatus(422);
        }

        $this->assertSame(0, TypingAttempt::query()->count());
    }

    public function test_an_empty_log_saves_nothing()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);

        $this->submit($user, $session['id'], [])->assertOk()->assertJsonPath('status', 'empty');
        $this->assertSame(0, TypingAttempt::query()->count());
    }

    public function test_scripted_typing_is_stored_as_flagged_and_does_not_count()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'paragraphs']);

        $this->submit($user, $session['id'], $this->typeLog($session['text'], gaps: [12]))
            ->assertOk()
            ->assertJsonPath('attempt.validationStatus', 'flagged');

        $stats = $user->statistics()->firstOrFail();
        $this->assertSame(0, $stats->attempts_count);
        $this->assertSame(0.0, (float) $stats->best_net_wpm);
    }

    public function test_passing_a_lesson_records_progress_once()
    {
        $user = User::factory()->create();
        $lesson = Lesson::query()->where('slug', 'meet-the-home-row')->firstOrFail();

        $session = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $this->submit($user, $session['id'], $this->typeLog($session['text']))
            ->assertOk()
            ->assertJsonPath('lesson.passed', true)
            ->assertJsonPath('lesson.passedNow', true);

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'status' => 'passed',
            'attempts_count' => 1,
        ]);
        $this->assertSame(1, $user->statistics()->firstOrFail()->lessons_completed);

        $again = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $this->submit($user, $again['id'], $this->typeLog($again['text']))
            ->assertJsonPath('lesson.passedNow', false);

        $this->assertSame(1, $user->statistics()->firstOrFail()->lessons_completed);
        $this->assertDatabaseHas('lesson_progress', ['lesson_id' => $lesson->id, 'attempts_count' => 2]);
    }

    public function test_a_lesson_is_not_passed_below_its_accuracy()
    {
        $user = User::factory()->create();
        $lesson = Lesson::query()->where('slug', 'meet-the-home-row')->firstOrFail();

        $session = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $text = $session['text'];
        // About a third wrong: well below the 85% pass mark.
        $mistakes = range(0, mb_strlen($text) - 1, 3);

        $this->submit($user, $session['id'], $this->typeLog($text, $mistakes))
            ->assertOk()
            ->assertJsonPath('lesson.passed', false);

        $this->assertDatabaseHas('lesson_progress', ['lesson_id' => $lesson->id, 'status' => 'in_progress']);
        $this->assertSame(0, $user->statistics()->firstOrFail()->lessons_completed);
    }

    public function test_timed_tests_end_at_the_limit()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'test', 'duration' => 15]);

        // Type for longer than 15 seconds; the server cuts off at exactly 15.
        $events = array_slice($this->typeLog($session['text']), 0, 100);

        $this->submit($user, $session['id'], $events)->assertOk();

        $attempt = TypingAttempt::query()->sole();
        $this->assertSame(15000, $attempt->elapsed_ms);
        $this->assertTrue($attempt->completed);
    }
}
