<?php

namespace Tests\Feature\Classroom;

use App\Domain\Classrooms\Actions\FinishCompetitions;
use App\Models\Achievement;
use App\Models\Competition;
use App\Models\CompetitionParticipant;
use App\Models\User;

class CompetitionsTest extends ClassroomTestCase
{
    /**
     * @param  list<int>  $gaps
     */
    private function compete(User $student, Competition $competition, array $gaps = self::HUMAN_GAPS, array $mistakes = []): void
    {
        $session = $this->startTyping($student, ['type' => 'competition', 'competition_id' => $competition->id]);
        $this->assertSame(60000, $session['rules']['timeLimitMs']);
        // The whole passage: fast typists finish the text, slower ones run out of time.
        $this->submit($student, $session['id'], $this->typeLog($session['text'], $mistakes, $gaps))->assertOk();
    }

    public function test_a_teacher_schedules_a_competition_for_their_class()
    {
        $classroom = $this->classroom();

        $this->actingAs($classroom->teacher)->post(route('teacher.competitions.store'), [
            'class_id' => $classroom->id,
            'title' => 'Friday showdown',
            'text_passage_id' => $this->passage()->id,
            'duration_seconds' => 60,
            'min_accuracy' => 90,
            'starts_at' => now()->addHour()->toIso8601String(),
            'ends_at' => now()->addHours(2)->toIso8601String(),
        ])->assertRedirect();

        $this->assertDatabaseHas('competitions', ['class_id' => $classroom->id, 'title' => 'Friday showdown', 'status' => 'scheduled']);

        $this->actingAs($this->teacher())->post(route('teacher.competitions.store'), [
            'class_id' => $classroom->id, 'title' => 'Not mine', 'text_passage_id' => $this->passage()->id,
            'duration_seconds' => 60, 'min_accuracy' => 90,
            'starts_at' => now()->toIso8601String(), 'ends_at' => now()->addHour()->toIso8601String(),
        ])->assertForbidden();
    }

    public function test_competitions_only_accept_attempts_while_live()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);

        $upcoming = $this->competition($classroom, ['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
        $this->actingAs($student)->postJson(route('typing-sessions.store'), ['type' => 'competition', 'competition_id' => $upcoming->id])->assertStatus(422);

        $cancelled = $this->competition($classroom, ['status' => 'cancelled']);
        $this->actingAs($student)->postJson(route('typing-sessions.store'), ['type' => 'competition', 'competition_id' => $cancelled->id])->assertStatus(422);
    }

    public function test_best_scores_are_ranked_and_the_winner_unlocks_the_achievement()
    {
        $classroom = $this->classroom();
        [$fast, $medium, $slow, $sloppy] = [$this->student(), $this->student(), $this->student(), $this->student()];
        $this->enrol($classroom, $fast, $medium, $slow, $sloppy);
        $competition = $this->competition($classroom);

        $this->compete($fast, $competition, [120, 140, 130, 150]);
        $this->compete($medium, $competition, [180, 200, 190]);
        $this->compete($slow, $competition, [300, 320, 310]);
        $this->compete($slow, $competition, [400, 420, 410]); // a worse retry doesn't count
        $this->compete($sloppy, $competition, [100, 110], range(0, 320, 3)); // below minimum accuracy

        $this->assertSame(2, CompetitionParticipant::query()->where('user_id', $slow->id)->value('attempts_count'));
        $this->assertNull(CompetitionParticipant::query()->where('user_id', $sloppy->id)->value('score'));

        // Not finished until the window and grace period are over.
        $this->travelTo($competition->ends_at->addSeconds(30));
        $this->assertSame(0, app(FinishCompetitions::class)->due());

        $this->travelTo($competition->ends_at->addSeconds($competition->duration_seconds + FinishCompetitions::GRACE_SECONDS + 1));
        $this->assertSame(1, app(FinishCompetitions::class)->due());

        $ranks = CompetitionParticipant::query()->where('competition_id', $competition->id)->pluck('final_rank', 'user_id');
        $this->assertSame(1, $ranks[$fast->id]);
        $this->assertSame(2, $ranks[$medium->id]);
        $this->assertSame(3, $ranks[$slow->id]);
        $this->assertNull($ranks[$sloppy->id]);
        $this->assertSame('finished', $competition->refresh()->status);

        $this->assertDatabaseHas('user_achievements', [
            'user_id' => $fast->id,
            'achievement_id' => Achievement::query()->where('key', 'competition_winner')->value('id'),
        ]);
        $this->assertDatabaseMissing('user_achievements', [
            'user_id' => $medium->id,
            'achievement_id' => Achievement::query()->where('key', 'competition_winner')->value('id'),
        ]);

        $this->actingAs($fast)->get(route('competitions.show', $competition))
            ->assertInertia(fn ($page) => $page->component('classes/competition')
                ->where('competition.phase', 'finished')
                ->where('mine.rank', 1)
                ->where('canCompete', false));
    }

    public function test_winning_a_tiny_competition_does_not_unlock_the_achievement()
    {
        $classroom = $this->classroom();
        [$a, $b] = [$this->student(), $this->student()];
        $this->enrol($classroom, $a, $b);
        $competition = $this->competition($classroom);

        $this->compete($a, $competition, [150, 160]);
        $this->compete($b, $competition, [250, 260]);

        $this->travelTo($competition->ends_at->addMinutes(10));
        app(FinishCompetitions::class)->due();

        $this->assertSame(1, CompetitionParticipant::query()->where('user_id', $a->id)->value('final_rank'));
        $this->assertDatabaseMissing('user_achievements', [
            'user_id' => $a->id,
            'achievement_id' => Achievement::query()->where('key', 'competition_winner')->value('id'),
        ]);
    }

    public function test_a_cancelled_competition_is_never_ranked()
    {
        $classroom = $this->classroom();
        $competition = $this->competition($classroom);

        $this->actingAs($classroom->teacher)->post(route('teacher.competitions.cancel', $competition))->assertRedirect();
        $this->travelTo($competition->ends_at->addHour());

        $this->assertSame(0, app(FinishCompetitions::class)->due());
        $this->assertSame('cancelled', $competition->refresh()->status);
    }
}
