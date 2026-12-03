<?php

namespace Tests\Feature\Classroom;

use App\Domain\Classrooms\ClassAnalytics;
use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Models\Leaderboard;
use App\Models\TypingSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClassAnalyticsTest extends ClassroomTestCase
{
    /**
     * Inserts a validated, completed attempt directly (the scoring path is
     * covered by the typing tests).
     */
    private function attempt(User $user, float $wpm, float $accuracy, string $endedAt, array $missed = []): void
    {
        $session = new TypingSession;
        $session->forceFill([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'context_type' => 'test',
            'mode' => 'test_60',
            'content_type' => 'generated',
            'content_body' => 'x',
            'content_checksum' => hash('sha256', 'x'),
            'rules' => ['backspace' => 'allowed', 'timeLimitMs' => 60000, 'allowPause' => false],
            'issued_at' => Carbon::parse($endedAt)->subMinutes(2),
            'expires_at' => Carbon::parse($endedAt)->addHour(),
            'consumed_at' => $endedAt,
        ])->save();

        DB::table('typing_attempts')->insert([
            'user_id' => $user->id,
            'session_id' => $session->id,
            'context_type' => 'test',
            'content_type' => 'generated',
            'content_id' => 0,
            'started_at' => $endedAt,
            'ended_at' => $endedAt,
            'elapsed_ms' => 60000,
            'chars_typed' => 300,
            'chars_correct' => 290,
            'chars_incorrect' => 10,
            'gross_wpm' => $wpm,
            'net_wpm' => $wpm,
            'accuracy' => $accuracy,
            'completed' => true,
            'validation_status' => 'valid',
            'missed_keys' => $missed === [] ? null : json_encode($missed),
        ]);
    }

    public function test_class_figures_and_needs_practice_flags()
    {
        $classroom = $this->classroom();
        [$steady, $slow, $careless, $idle] = [$this->student(), $this->student(), $this->student(), $this->student()];
        $this->enrol($classroom, $steady, $slow, $careless, $idle);

        $recent = now()->subDay();

        // Steady: 10 attempts improving from 30 to 48 WPM.
        foreach (range(0, 9) as $i) {
            $this->attempt($steady, 30 + $i * 2, 96, $recent->copy()->subHours(10 - $i)->toDateTimeString());
        }

        $this->attempt($slow, 15, 95, $recent->toDateTimeString());
        $this->attempt($careless, 45, 70, $recent->toDateTimeString());
        $this->attempt($idle, 40, 95, now()->subDays(10)->toDateTimeString());

        $data = app(ClassAnalytics::class)->forClass($classroom);
        $byId = collect($data['students'])->keyBy('id');

        $this->assertSame(4, $data['summary']['enrolled']);
        $this->assertSame(3, $data['summary']['activeThisWeek']);
        $this->assertSame(10, $byId[$steady->id]['attempts']);
        $this->assertSame(39.0, $byId[$steady->id]['averageWpm']);
        // Last five (40..48, avg 44) minus first five (30..38, avg 34).
        $this->assertSame(10.0, $byId[$steady->id]['improvement']);
        $this->assertNull($byId[$slow->id]['improvement']);

        $this->assertSame([], $byId[$steady->id]['flags']);
        $this->assertSame(['slow'], $byId[$slow->id]['flags']);
        $this->assertSame(['low_accuracy'], $byId[$careless->id]['flags']);
        $this->assertSame(['inactive'], $byId[$idle->id]['flags']);
    }

    public function test_flagged_attempts_and_other_classes_do_not_count()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $outsider = $this->student();
        $this->enrol($classroom, $student);
        $this->attempt($student, 40, 95, now()->subHour()->toDateTimeString());
        $this->attempt($outsider, 90, 99, now()->subHour()->toDateTimeString());
        DB::table('typing_attempts')->where('user_id', $student->id)->update(['validation_status' => 'flagged']);

        $data = app(ClassAnalytics::class)->forClass($classroom);

        $this->assertCount(1, $data['students']);
        $this->assertSame(0, $data['students'][0]['attempts']);
        $this->assertNull($data['summary']['averageWpm']);
    }

    public function test_the_class_csv_is_only_for_the_teacher()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);
        $this->attempt($student, 40, 95, now()->subHour()->toDateTimeString());

        $response = $this->actingAs($classroom->teacher)->get(route('teacher.classes.report', $classroom))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Average net WPM', $csv);
        $this->assertStringContainsString($student->username, $csv);

        $this->actingAs($student)->get(route('teacher.classes.report', $classroom))->assertForbidden();
    }

    public function test_student_detail_shows_weakest_keys()
    {
        $classroom = $this->classroom();
        $student = $this->student();
        $this->enrol($classroom, $student);
        $this->attempt($student, 40, 95, now()->subHours(2)->toDateTimeString(), ['e' => 3, ';' => 1]);
        $this->attempt($student, 42, 96, now()->subHour()->toDateTimeString(), ['e' => 2, 'r' => 4]);

        $this->actingAs($classroom->teacher)->get(route('teacher.students.show', $student))
            ->assertInertia(fn ($page) => $page->component('teacher/students/show')
                ->has('attempts', 2)
                ->where('weakKeys.0', ['key' => 'e', 'misses' => 5])
                ->where('weakKeys.1', ['key' => 'r', 'misses' => 4]));
    }

    public function test_the_class_board_ranks_members_even_when_hidden_from_public_boards()
    {
        $classroom = $this->classroom();
        $student = User::factory()->schoolManaged()->create();
        $student->profile->forceFill(['show_on_leaderboards' => false])->save();
        $outsider = $this->student();
        $this->enrol($classroom, $student);

        foreach ([$student, $outsider] as $user) {
            $session = $this->startTyping($user, ['type' => 'test', 'duration' => 15]);
            $this->submit($user, $session['id'], array_slice($this->typeLog($session['text']), 0, 90))->assertOk();
        }

        $board = Leaderboard::query()->where('key', 'class_weekly')->firstOrFail();
        $rows = app(LeaderboardQuery::class)->page($board, $classroom->id, PeriodKey::for('weekly', now()))['rows'];

        $this->assertSame([$student->id], array_column($rows, 'userId'));

        $global = Leaderboard::query()->where('key', 'global_weekly')->firstOrFail();
        $this->assertNotContains($student->id, array_column(app(LeaderboardQuery::class)->page($global, 0, PeriodKey::for('weekly', now()))['rows'], 'userId'));

        $this->actingAs($student)->get(route('classes.show', $classroom))
            ->assertInertia(fn ($page) => $page->has('leaderboard', 1)->where('myRank', 1));
    }
}
