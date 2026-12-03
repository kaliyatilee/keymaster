<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Billing\Entitlements;
use App\Domain\Classrooms\Actions\ManageClassroom;
use App\Domain\Classrooms\ClassAnalytics;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(Request $request, Entitlements $entitlements): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $classes = Classroom::query()
            ->taughtBy($teacher)
            ->with('teacher.profile')
            ->withCount('students')
            ->orderByRaw('archived_at is not null')
            ->orderBy('name')
            ->get()
            ->map(fn (Classroom $c) => ClassroomPresenter::classroom($c, true))
            ->all();

        $school = $entitlements->schoolOf($teacher);

        return Inertia::render('teacher/classes/index', [
            'classes' => $classes,
            'defaultTimezone' => $teacher->timezone,
            'plan' => ($school !== null ? $entitlements->forSchool($school) : $entitlements->forUser($teacher))->toArray(),
            'schoolName' => $school?->name,
        ]);
    }

    public function store(Request $request, ManageClassroom $manage): RedirectResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $classroom = $manage->create($teacher, $this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Class created. Share the join code with your students.']);

        return redirect()->route('teacher.classes.show', $classroom);
    }

    public function show(Request $request, Classroom $classroom, ClassAnalytics $analytics, LeaderboardQuery $leaderboards): Response
    {
        Gate::authorize('manage', $classroom);
        $classroom->load('teacher.profile');

        $board = Leaderboard::query()->where('key', 'class_weekly')->where('is_active', true)->first();

        return Inertia::render('teacher/classes/show', [
            'classroom' => ClassroomPresenter::classroom($classroom, true),
            'analytics' => $analytics->forClass($classroom),
            'announcements' => $classroom->announcements()->with('author.profile')->latest()->limit(20)->get()
                ->map(fn (Announcement $a) => ClassroomPresenter::announcement($a))->all(),
            'assignments' => $classroom->assignments()->with(['classroom', 'lesson', 'passage'])->orderByDesc('due_at')->get()
                ->map(fn (Assignment $a) => ClassroomPresenter::assignment($a))->all(),
            'competitions' => $classroom->competitions()->with(['classroom', 'passage'])->orderByDesc('starts_at')->get()
                ->map(fn (Competition $c) => ClassroomPresenter::competition($c))->all(),
            'leaderboard' => $board !== null
                ? array_slice($leaderboards->page($board, $classroom->id, PeriodKey::for('weekly', now()))['rows'], 0, 10)
                : [],
        ]);
    }

    public function update(Request $request, Classroom $classroom, ManageClassroom $manage): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        /** @var User $teacher */
        $teacher = $request->user();

        $data = $this->validated($request) + $request->validate(['join_enabled' => ['sometimes', 'boolean']]);
        $manage->update($teacher, $classroom, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Class updated.']);

        return back();
    }

    public function archive(Request $request, Classroom $classroom, ManageClassroom $manage): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        /** @var User $teacher */
        $teacher = $request->user();

        $archive = $request->boolean('archived', true);
        $manage->archive($teacher, $classroom, $archive);

        Inertia::flash('toast', ['type' => 'success', 'message' => $archive ? 'Class archived. Students can no longer join.' : 'Class restored.']);

        return back();
    }

    public function regenerateCode(Request $request, Classroom $classroom, ManageClassroom $manage): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        /** @var User $teacher */
        $teacher = $request->user();

        $manage->regenerateCode($teacher, $classroom);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'New join code created. The old code no longer works.']);

        return back();
    }

    /**
     * @return array{name: string, description: string|null, grade_level: string|null, timezone: string}
     */
    private function validated(Request $request): array
    {
        /** @var array{name: string, description: string|null, grade_level: string|null, timezone: string} */
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'grade_level' => ['nullable', 'string', 'max:30'],
            'timezone' => ['required', 'timezone:all'],
        ]);
    }
}
