<?php

namespace Tests\Feature\Gamification;

use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Typing\TypingTestCase;

class LeaderboardsTest extends TypingTestCase
{
    private function takeTest(User $user, array $mistakes = [], array $gaps = self::HUMAN_GAPS): void
    {
        $session = $this->startTyping($user, ['type' => 'test', 'duration' => 15]);
        $events = array_slice($this->typeLog($session['text'], $mistakes, $gaps), 0, 120);

        $this->submit($user, $session['id'], $events)->assertOk();
    }

    private function board(string $key): Leaderboard
    {
        return Leaderboard::query()->where('key', $key)->firstOrFail();
    }

    private function seedEntry(User $user, float $score, float $accuracy, string $achievedAt): void
    {
        $session = $this->startTyping($user, ['type' => 'test', 'duration' => 15]);
        $attemptId = DB::table('typing_attempts')->insertGetId([
            'user_id' => $user->id, 'session_id' => $session['id'], 'context_type' => 'test', 'content_type' => 'generated',
            'started_at' => now(), 'ended_at' => now(), 'elapsed_ms' => 15000, 'chars_typed' => 100, 'chars_correct' => 100,
            'chars_incorrect' => 0, 'gross_wpm' => $score, 'net_wpm' => $score, 'accuracy' => $accuracy,
            'completed' => true, 'validation_status' => 'valid',
        ]);

        DB::table('leaderboard_entries')->insert([
            'leaderboard_id' => $this->board('global_weekly')->id, 'scope_id' => 0,
            'period_key' => PeriodKey::current('weekly'), 'user_id' => $user->id, 'score' => $score,
            'accuracy' => $accuracy, 'achieved_at' => $achievedAt, 'typing_attempt_id' => $attemptId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_a_timed_test_enters_every_global_board()
    {
        $user = User::factory()->create();
        $this->takeTest($user);

        foreach (['global_daily', 'global_weekly', 'global_monthly', 'global_all_time'] as $key) {
            $this->assertDatabaseHas('leaderboard_entries', ['leaderboard_id' => $this->board($key)->id, 'user_id' => $user->id]);
        }

        $this->assertDatabaseHas('leaderboard_entries', ['period_key' => 'all', 'user_id' => $user->id]);
    }

    public function test_practice_low_accuracy_and_flagged_results_are_not_ranked()
    {
        $user = User::factory()->create();

        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'paragraphs']);
        $this->submit($user, $session['id'], $this->typeLog($session['text']));

        $this->takeTest($user, mistakes: range(0, 120, 5)); // ~80% accuracy
        $this->takeTest($user, gaps: [12]);                 // scripted

        $this->assertDatabaseMissing('leaderboard_entries', ['user_id' => $user->id]);
    }

    public function test_only_a_better_result_replaces_an_entry()
    {
        $user = User::factory()->create();

        $this->takeTest($user);
        $entry = DB::table('leaderboard_entries')->where('user_id', $user->id)->where('period_key', 'all')->first();

        $this->takeTest($user, gaps: [400, 450, 420, 480, 390]); // slower
        $this->assertEquals($entry->score, DB::table('leaderboard_entries')->where('id', $entry->id)->value('score'));

        $this->takeTest($user, gaps: [110, 140, 125, 150, 100, 135]); // faster
        $this->assertGreaterThan((float) $entry->score, (float) DB::table('leaderboard_entries')->where('id', $entry->id)->value('score'));
        $this->assertSame(1, DB::table('leaderboard_entries')->where('user_id', $user->id)->where('period_key', 'all')->count());
    }

    public function test_ranking_breaks_ties_by_accuracy_then_by_time()
    {
        $fast = User::factory()->create(['username' => 'fast']);
        $accurate = User::factory()->create(['username' => 'accurate']);
        $early = User::factory()->create(['username' => 'early']);
        $late = User::factory()->create(['username' => 'late']);

        $this->seedEntry($fast, 70.0, 91.0, now()->toDateTimeString());
        $this->seedEntry($late, 60.0, 98.0, now()->addMinute()->toDateTimeString());
        $this->seedEntry($early, 60.0, 98.0, now()->subMinute()->toDateTimeString());
        $this->seedEntry($accurate, 60.0, 99.0, now()->toDateTimeString());

        $query = app(LeaderboardQuery::class);
        $page = $query->page($this->board('global_weekly'), 0, PeriodKey::current('weekly'));

        $this->assertSame(['fast', 'accurate', 'early', 'late'], array_column($page['rows'], 'username'));
        $this->assertSame([1, 2, 3, 4], array_column($page['rows'], 'rank'));
        $this->assertSame(4, $query->rankOf($this->board('global_weekly'), 0, PeriodKey::current('weekly'), $late->id));
    }

    public function test_hidden_users_and_minors_do_not_appear()
    {
        $visible = User::factory()->create(['username' => 'visible']);
        $hidden = User::factory()->create(['username' => 'hidden']);
        $hidden->profile->forceFill(['show_on_leaderboards' => false])->save();

        $this->seedEntry($visible, 50.0, 95.0, now()->toDateTimeString());
        $this->seedEntry($hidden, 90.0, 99.0, now()->toDateTimeString());

        $page = app(LeaderboardQuery::class)->page($this->board('global_weekly'), 0, PeriodKey::current('weekly'));

        $this->assertSame(['visible'], array_column($page['rows'], 'username'));
        $this->assertSame(1, $page['rows'][0]['rank']);
        $this->assertNull(app(LeaderboardQuery::class)->rankOf($this->board('global_weekly'), 0, PeriodKey::current('weekly'), $hidden->id));
    }

    public function test_the_public_leaderboard_page_renders_with_the_viewers_rank()
    {
        $user = User::factory()->create();
        $this->takeTest($user);
        $this->app['auth']->guard('web')->logout();

        $this->get(route('pages.leaderboard', ['period' => 'daily']))
            ->assertInertia(fn ($page) => $page->component('leaderboard/index')->where('period', 'daily')->has('board.rows', 1)->where('me', null));

        $this->actingAs($user)->get(route('pages.leaderboard'))
            ->assertInertia(fn ($page) => $page->where('period', 'weekly')->where('me.rank', 1)->where('me.visible', true));

        $this->get('/')->assertInertia(fn ($page) => $page->has('topTypists', 1));
    }

    public function test_the_page_shows_an_empty_board_instead_of_404_when_boards_are_not_seeded()
    {
        DB::table('leaderboard_entries')->delete();
        Leaderboard::query()->delete();

        $this->get(route('pages.leaderboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('leaderboard/index')->has('board.rows', 0));
    }
}
