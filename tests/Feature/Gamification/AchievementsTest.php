<?php

namespace Tests\Feature\Gamification;

use App\Domain\Gamification\AchievementEvaluator;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Typing\TypingTestCase;

class AchievementsTest extends TypingTestCase
{
    public function test_passing_the_first_lesson_unlocks_first_lesson_once_with_its_xp()
    {
        $user = User::factory()->create();
        $lesson = Lesson::query()->where('slug', 'meet-the-home-row')->firstOrFail();

        $session = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $response = $this->submit($user, $session['id'], $this->typeLog($session['text']))->assertOk();

        $keys = array_column($response->json('rewards.achievements'), 'key');
        $this->assertContains('first_lesson', $keys);
        $this->assertContains('perfect_lesson', $keys);

        $again = $this->startTyping($user, ['type' => 'lesson', 'lesson_id' => $lesson->id]);
        $second = $this->submit($user, $again['id'], $this->typeLog($again['text']))->assertOk();

        $this->assertNotContains('first_lesson', array_column($second->json('rewards.achievements'), 'key'));
        $this->assertSame(1, DB::table('user_achievements')
            ->join('achievements', 'achievements.id', '=', 'user_achievements.achievement_id')
            ->where('user_id', $user->id)->where('achievements.key', 'first_lesson')->count());
        $this->assertSame(1, DB::table('xp_transactions')->where('user_id', $user->id)->where('rule_key', 'achievement_unlocked')
            ->where('idempotency_key', 'like', 'achievement:%')->whereIn('source_id', DB::table('achievements')->where('key', 'first_lesson')->pluck('id'))->count());
    }

    public function test_speed_achievements_need_the_accuracy_too()
    {
        $user = User::factory()->create();
        $evaluator = app(AchievementEvaluator::class);

        $this->assertFalse($evaluator->isMet($user, ['type' => 'net_wpm_reached', 'wpm' => 10, 'min_accuracy' => 80]));

        $session = $this->startTyping($user, ['type' => 'practice', 'mode' => 'words']);
        $text = $session['text'];
        $this->submit($user, $session['id'], $this->typeLog($text, range(0, mb_strlen($text) - 1, 2)))->assertOk();

        // About 50% accuracy: fast enough, but not accurate enough.
        $this->assertFalse($evaluator->isMet($user, ['type' => 'net_wpm_reached', 'wpm' => 10, 'min_accuracy' => 80]));
    }

    public function test_the_achievements_page_lists_locked_and_unlocked_badges()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('achievements'))
            ->assertInertia(fn ($page) => $page
                ->component('achievements/index')
                ->where('unlockedCount', 0)
                ->has('achievements', 12)); // competition_winner is inactive until Phase 5
    }
}
