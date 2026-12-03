<?php

namespace Tests\Feature\Gamification;

use App\Domain\Gamification\RewardSummary;
use App\Domain\Gamification\XpLedger;
use App\Models\Lesson;
use App\Models\User;
use App\Models\XpRule;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Typing\TypingTestCase;

class XpAndLevelsTest extends TypingTestCase
{
    public function test_an_award_is_paid_once_per_idempotency_key()
    {
        $user = User::factory()->create();
        $ledger = app(XpLedger::class);

        $this->assertSame(15, $ledger->award($user, 'daily_goal_met', 'goal:1:2026-12-03', 'Daily goal'));
        $this->assertSame(0, $ledger->award($user, 'daily_goal_met', 'goal:1:2026-12-03', 'Daily goal'));

        $this->assertSame(15, $user->statistics()->firstOrFail()->xp_total);
        $this->assertDatabaseCount('xp_transactions', 1);
    }

    public function test_daily_caps_limit_xp_per_local_day()
    {
        $user = User::factory()->create(['timezone' => 'Africa/Harare']);
        $ledger = app(XpLedger::class);
        $paid = 0;

        foreach (range(1, 25) as $i) {
            $paid += $ledger->award($user, 'practice_completed', "attempt:{$i}", 'Practice');
        }

        $this->assertSame(100, $paid); // 5 XP each, capped at 100 a day

        $this->travel(1)->days();
        $this->assertSame(5, $ledger->award($user, 'practice_completed', 'attempt:next-day', 'Practice'));
    }

    public function test_inactive_rules_pay_nothing()
    {
        $user = User::factory()->create();
        XpRule::query()->where('key', 'daily_goal_met')->update(['is_active' => false]);

        $this->assertSame(0, app(XpLedger::class)->award($user, 'daily_goal_met', 'k', 'Daily goal'));
    }

    public function test_crossing_a_threshold_levels_the_user_up()
    {
        $user = User::factory()->create();
        $summary = new RewardSummary;

        app(XpLedger::class)->award($user, 'achievement_unlocked', 'big', 'Test', amount: 260, summary: $summary);

        $this->assertSame(['number' => 3, 'name' => 'Key Explorer'], $summary->levelUp);
        $this->assertSame(3, $user->statistics()->firstOrFail()->level->level_number);
    }

    public function test_completing_a_practice_drill_earns_xp_and_reports_it()
    {
        $user = User::factory()->create();
        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'paragraphs']);

        $this->submit($user, $session['id'], $this->typeLog($session['text']))
            ->assertOk()
            ->assertJsonPath('rewards.xp.0.key', 'practice_completed')
            ->assertJsonPath('rewards.xp.0.amount', 5);

        $this->assertGreaterThanOrEqual(5, $user->statistics()->firstOrFail()->xp_total);
    }

    public function test_short_or_flagged_attempts_earn_no_practice_xp()
    {
        $user = User::factory()->create();

        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);
        $events = array_slice($this->typeLog($session['text']), 0, 20);
        $events[] = [(int) end($events)[0] + 200, 'e'];
        $this->submit($user, $session['id'], $events)->assertOk();

        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'paragraphs']);
        $this->submit($user, $session['id'], $this->typeLog($session['text'], gaps: [12]))->assertOk();

        $this->assertDatabaseMissing('xp_transactions', ['user_id' => $user->id, 'rule_key' => 'practice_completed']);
    }

    public function test_passing_a_lesson_pays_its_xp_once_then_replay_xp()
    {
        $user = User::factory()->create();
        $lesson = Lesson::query()->where('slug', 'meet-the-home-row')->firstOrFail();

        $first = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $this->submit($user, $first['id'], $this->typeLog($first['text']))->assertOk();

        $again = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $this->submit($user, $again['id'], $this->typeLog($again['text']))->assertOk();

        $this->assertSame(1, DB::table('xp_transactions')->where('user_id', $user->id)->where('rule_key', 'lesson_first_pass')->count());
        $this->assertSame($lesson->xp_reward, (int) DB::table('xp_transactions')->where('rule_key', 'lesson_first_pass')->value('amount'));
        $this->assertSame(1, DB::table('xp_transactions')->where('user_id', $user->id)->where('rule_key', 'lesson_replay')->count());
    }
}
