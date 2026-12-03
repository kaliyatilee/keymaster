<?php

namespace App\Http\Controllers\Classroom;

use App\Domain\Classrooms\Actions\FinishCompetitions;
use App\Domain\Classrooms\Actions\ManageMembership;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Domain\Identity\Actions\BecomeTeacher;
use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\Leaderboard;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The student side of classes: join with a code, see announcements,
 * assignments, competitions and the class leaderboard.
 */
class StudentClassController extends Controller
{
    public function index(Request $request, BecomeTeacher $becomeTeacher): Response
    {
        /** @var User $user */
        $user = $request->user();

        $classes = Classroom::query()
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id)->where('role', 'student')->where('status', 'active'))
            ->with('teacher.profile')
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $classIds = $classes->pluck('id');

        return Inertia::render('classes/index', [
            'classes' => $classes->map(fn (Classroom $c) => ClassroomPresenter::classroom($c))->values()->all(),
            'assignments' => $this->assignmentsFor($user, Assignment::query()->whereIn('class_id', $classIds)
                ->where('status', 'published')->where('opens_at', '<=', now())->where('due_at', '>', now()->subDays(7))
                ->orderBy('due_at')->limit(20)),
            'canJoin' => $user->hasPermission('classes.join'),
            'canStartTeaching' => ! $user->hasRole(RoleName::Teacher) && $becomeTeacher->canTeach($user),
        ]);
    }

    public function join(Request $request, ManageMembership $membership): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $classroom = $membership->join($user, (string) $data['code']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Welcome to '.$classroom->name.'!']);

        return redirect()->route('classes.show', $classroom);
    }

    public function show(Request $request, Classroom $classroom, LeaderboardQuery $leaderboards, FinishCompetitions $finisher): Response
    {
        Gate::authorize('view', $classroom);

        /** @var User $user */
        $user = $request->user();

        $classroom->load('teacher.profile');
        $finisher->due();

        $board = Leaderboard::query()->where('key', 'class_weekly')->where('is_active', true)->first();
        $periodKey = PeriodKey::for('weekly', now());

        return Inertia::render('classes/show', [
            'classroom' => ClassroomPresenter::classroom($classroom),
            'announcements' => $classroom->announcements()->with('author.profile')->latest()->limit(10)->get()
                ->map(fn (Announcement $a) => ClassroomPresenter::announcement($a))->values()->all(),
            'assignments' => $this->assignmentsFor($user, $classroom->assignments()->getQuery()
                ->where('status', '!=', 'draft')->where('opens_at', '<=', now())->orderByDesc('due_at')),
            'competitions' => $classroom->competitions()->where('status', '!=', 'cancelled')->with(['classroom', 'passage'])
                ->orderByDesc('starts_at')->limit(10)->get()
                ->map(fn (Competition $c) => ClassroomPresenter::competition($c))->values()->all(),
            'leaderboard' => $board !== null ? array_slice($leaderboards->page($board, $classroom->id, $periodKey)['rows'], 0, 10) : [],
            'myRank' => $board !== null ? $leaderboards->rankOf($board, $classroom->id, $periodKey, $user->id) : null,
            'isMember' => $classroom->hasStudent($user),
        ]);
    }

    public function leave(Request $request, Classroom $classroom, ManageMembership $membership): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($classroom->hasStudent($user), 404);

        if ($user->isSchoolManaged()) {
            return back()->withErrors(['class' => 'Your school manages this account, so ask your teacher if you need to change class.']);
        }

        $membership->leave($user, $classroom);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'You left '.$classroom->name.'.']);

        return redirect()->route('classes');
    }

    public function assignment(Request $request, Assignment $assignment): Response
    {
        Gate::authorize('view', $assignment);

        /** @var User $user */
        $user = $request->user();

        $assignment->load(['classroom', 'lesson', 'passage']);
        $submission = AssignmentSubmission::query()->where('assignment_id', $assignment->id)->where('user_id', $user->id)->first();
        $used = $submission !== null ? $submission->attempts_count : 0;

        return Inertia::render('classes/assignment', [
            'assignment' => ClassroomPresenter::assignment($assignment),
            'submission' => $this->presentSubmission($submission),
            'attemptsLeft' => $assignment->max_attempts !== null ? max(0, $assignment->max_attempts - $this->attemptsUsed($user, $assignment)) : null,
            'attemptsUsed' => $used,
            'request' => ['type' => 'assignment', 'assignment_id' => $assignment->id],
        ]);
    }

    public function competition(Request $request, Competition $competition, FinishCompetitions $finisher): Response
    {
        Gate::authorize('view', $competition);

        /** @var User $user */
        $user = $request->user();

        $finisher->finishIfDue($competition);
        $competition->load(['classroom', 'passage']);
        $standings = ClassroomPresenter::standings($competition);
        $mine = array_values(array_filter($standings, fn (array $r) => $r['userId'] === $user->id))[0] ?? null;

        return Inertia::render('classes/competition', [
            'competition' => ClassroomPresenter::competition($competition),
            'standings' => $standings,
            'mine' => $mine,
            'canCompete' => $competition->isLive() && $competition->classroom->hasStudent($user),
            'request' => ['type' => 'competition', 'competition_id' => $competition->id],
        ]);
    }

    /**
     * @param  Builder<Assignment>  $query
     * @return list<array<string, mixed>>
     */
    private function assignmentsFor(User $user, Builder $query): array
    {
        $assignments = $query->with(['classroom', 'lesson', 'passage'])->get();
        $submissions = AssignmentSubmission::query()
            ->where('user_id', $user->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        return array_values($assignments->map(fn (Assignment $a) => ClassroomPresenter::assignment($a) + [
            'submission' => $this->presentSubmission($submissions->get($a->id)),
        ])->all());
    }

    /**
     * @return array{status: string, attempts: int, bestWpm: float|null, bestAccuracy: float|null, metTargetAt: string|null}|null
     */
    private function presentSubmission(?AssignmentSubmission $submission): ?array
    {
        if ($submission === null) {
            return null;
        }

        return [
            'status' => $submission->status,
            'attempts' => $submission->attempts_count,
            'bestWpm' => $submission->best_net_wpm !== null ? (float) $submission->best_net_wpm : null,
            'bestAccuracy' => $submission->best_accuracy !== null ? (float) $submission->best_accuracy : null,
            'metTargetAt' => $submission->met_target_at?->toISOString(),
        ];
    }

    private function attemptsUsed(User $user, Assignment $assignment): int
    {
        return TypingAttempt::query()
            ->where('user_id', $user->id)
            ->where('context_type', 'assignment')
            ->where('context_id', $assignment->id)
            ->count();
    }
}
