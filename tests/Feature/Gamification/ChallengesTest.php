<?php

namespace Tests\Feature\Gamification;

use App\Domain\Challenges\ChallengeScheduler;
use App\Models\Challenge;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Typing\TypingTestCase;

class ChallengesTest extends TypingTestCase
{
    public function test_current_challenges_are_created_once_per_period()
    {
        $this->travelTo(Carbon::parse('2026-12-03 10:00', 'UTC'));

        $first = app(ChallengeScheduler::class)->ensureCurrent();
        $second = app(ChallengeScheduler::class)->ensureCurrent();

        $this->assertSame(['daily-2026-12-03', 'weekly-2026-W49', 'monthly-2026-12'], array_map(fn ($c) => $c->slug, $first));
        $this->assertSame(array_map(fn ($c) => $c->id, $first), array_map(fn ($c) => $c->id, $second));
        $this->assertSame(3, Challenge::query()->count());

        $this->travelTo(Carbon::parse('2026-12-04 00:30', 'UTC'));
        app(ChallengeScheduler::class)->ensureCurrent();
        $this->assertSame(4, Challenge::query()->count());
    }

    public function test_every_participant_gets_identical_text_and_rules()
    {
        $daily = app(ChallengeScheduler::class)->ensureCurrent()[0];
        $a = $this->startTyping(User::factory()->create(), ['type' => 'challenge', 'challenge' => $daily->slug]);
        $b = $this->startTyping(User::factory()->create(), ['type' => 'challenge', 'challenge' => $daily->slug]);

        $this->assertSame($a['text'], $b['text']);
        $this->assertSame($a['rules'], $b['rules']);
        $this->assertSame(60000, $a['rules']['timeLimitMs']);
    }

    public function test_qualifying_pays_the_challenge_xp_once()
    {
        $user = User::factory()->create();
        $daily = app(ChallengeScheduler::class)->ensureCurrent()[0];

        foreach ([1, 2] as $_) {
            $session = $this->startTyping($user, ['type' => 'challenge', 'challenge' => $daily->slug]);
            $this->submit($user, $session['id'], array_slice($this->typeLog($session['text']), 0, 320))->assertOk();
        }

        $this->assertSame(2, DB::table('challenge_attempts')->where('user_id', $user->id)->where('qualified', true)->count());
        $this->assertSame(1, DB::table('xp_transactions')->where('user_id', $user->id)->where('rule_key', 'challenge_completed')->count());
        $this->assertSame($daily->xp_reward, (int) DB::table('xp_transactions')->where('rule_key', 'challenge_completed')->value('amount'));
    }

    public function test_low_accuracy_does_not_qualify()
    {
        $user = User::factory()->create();
        $daily = app(ChallengeScheduler::class)->ensureCurrent()[0];

        $session = $this->startTyping($user, ['type' => 'challenge', 'challenge' => $daily->slug]);
        $events = array_slice($this->typeLog($session['text'], range(0, 400, 4)), 0, 320);
        $this->submit($user, $session['id'], $events)->assertOk();

        $this->assertDatabaseHas('challenge_attempts', ['user_id' => $user->id, 'qualified' => false]);
        $this->assertDatabaseMissing('xp_transactions', ['user_id' => $user->id, 'rule_key' => 'challenge_completed']);
    }

    public function test_closed_challenges_cannot_be_started()
    {
        $this->travelTo(Carbon::parse('2026-12-03 10:00', 'UTC'));
        $daily = app(ChallengeScheduler::class)->ensureCurrent()[0];
        $this->travelTo(Carbon::parse('2026-12-05 10:00', 'UTC'));

        $this->actingAs(User::factory()->create())
            ->postJson(route('typing-sessions.store'), ['type' => 'challenge', 'challenge' => $daily->slug])
            ->assertStatus(410);
    }

    public function test_challenge_pages_render()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('challenges'))
            ->assertInertia(fn ($page) => $page->component('challenges/index')->has('current', 3));

        $daily = Challenge::query()->where('category', 'daily')->firstOrFail();

        $this->actingAs($user)->get(route('challenges.show', $daily))
            ->assertInertia(fn ($page) => $page->component('challenges/show')->where('request.challenge', $daily->slug));
    }
}
