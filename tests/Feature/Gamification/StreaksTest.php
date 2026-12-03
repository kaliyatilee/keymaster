<?php

namespace Tests\Feature\Gamification;

use App\Models\User;
use App\Models\UserStreak;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Typing\TypingTestCase;

class StreaksTest extends TypingTestCase
{
    private function learner(string $timezone = 'Africa/Harare'): User
    {
        $user = User::factory()->create(['timezone' => $timezone]);
        $user->profile->forceFill(['daily_goal_minutes' => 1])->save();

        return $user;
    }

    /** One paragraphs drill is over a minute of typing: enough for a 1-minute goal. */
    private function practise(User $user): array
    {
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'paragraphs']);

        return $this->submit($user, $session['id'], $this->typeLog($session['text']))->assertOk()->json();
    }

    public function test_meeting_the_daily_goal_starts_a_streak_and_pays_once_per_day()
    {
        $user = $this->learner();

        $response = $this->practise($user);
        $this->assertTrue($response['rewards']['dailyGoalMet']);
        $this->assertSame(['current' => 1, 'extended' => true], $response['rewards']['streak']);

        $second = $this->practise($user);
        $this->assertFalse($second['rewards']['dailyGoalMet']);

        $this->assertSame(1, DB::table('xp_transactions')->where('user_id', $user->id)->where('rule_key', 'daily_goal_met')->count());
        $this->assertSame(1, UserStreak::query()->findOrFail($user->id)->current_length);
    }

    public function test_consecutive_days_extend_and_a_gap_resets()
    {
        $user = $this->learner();

        $this->travelTo(Carbon::parse('2026-12-01 08:00', 'UTC'));
        $this->practise($user);
        $this->travelTo(Carbon::parse('2026-12-02 08:00', 'UTC'));
        $this->practise($user);
        $this->travelTo(Carbon::parse('2026-12-03 08:00', 'UTC'));
        $third = $this->practise($user);

        $this->assertSame(3, $third['rewards']['streak']['current']);
        $this->assertDatabaseHas('xp_transactions', ['user_id' => $user->id, 'rule_key' => 'streak_3']);

        $this->travelTo(Carbon::parse('2026-12-05 08:00', 'UTC')); // skipped the 4th
        $after = $this->practise($user);

        $streak = UserStreak::query()->findOrFail($user->id);
        $this->assertSame(1, $after['rewards']['streak']['current']);
        $this->assertSame(3, $streak->longest_length);
    }

    public function test_days_follow_the_learners_own_timezone()
    {
        $user = $this->learner('Africa/Harare'); // UTC+2

        // 22:30 UTC on the 3rd is 00:30 on the 4th in Harare.
        $this->travelTo(Carbon::parse('2026-12-03 22:30', 'UTC'));
        $this->practise($user);

        $this->assertDatabaseHas('practice_days', ['user_id' => $user->id, 'local_date' => '2026-12-04', 'qualified' => true]);

        // 21:00 UTC on the 4th is still the 4th in Harare: no second qualifying day.
        $this->travelTo(Carbon::parse('2026-12-04 21:00', 'UTC'));
        $this->practise($user);
        $this->assertSame(1, UserStreak::query()->findOrFail($user->id)->current_length);

        // 22:30 UTC on the 4th is the 5th in Harare: the streak grows.
        $this->travelTo(Carbon::parse('2026-12-04 22:30', 'UTC'));
        $this->practise($user);
        $this->assertSame(2, UserStreak::query()->findOrFail($user->id)->current_length);
    }

    public function test_a_broken_streak_shows_as_zero_on_the_dashboard()
    {
        $user = $this->learner();

        $this->travelTo(Carbon::parse('2026-12-01 08:00', 'UTC'));
        $this->practise($user);

        $this->travelTo(Carbon::parse('2026-12-04 08:00', 'UTC'));
        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('streak.current', 0)->where('streak.longest', 1));
    }
}
