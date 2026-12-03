<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Admin\AuditLogger;
use App\Domain\Classrooms\Actions\FinishCompetitions;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\TextPassage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CompetitionController extends Controller
{
    public const DURATIONS = [30, 60, 120, 180];

    public function index(Request $request, FinishCompetitions $finisher): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $finisher->due();

        return Inertia::render('teacher/competitions/index', [
            'competitions' => Competition::query()
                ->whereIn('class_id', Classroom::query()->taughtBy($teacher)->select('id'))
                ->with(['classroom', 'passage'])
                ->orderByDesc('starts_at')
                ->limit(200)
                ->get()
                ->map(fn (Competition $c) => ClassroomPresenter::competition($c))
                ->all(),
            'hasClasses' => Classroom::query()->taughtBy($teacher)->whereNull('archived_at')->exists(),
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        return Inertia::render('teacher/competitions/create', [
            'classes' => Classroom::query()->taughtBy($teacher)->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])
                ->map(fn (Classroom $c) => ['id' => $c->id, 'name' => $c->name])->values()->all(),
            'selectedClassId' => $request->integer('class') ?: null,
            'passages' => TextPassage::query()->where('status', 'active')->where('source', 'system')->whereNotNull('title')
                ->orderBy('title')->get()
                ->map(fn (TextPassage $p) => ['id' => $p->id, 'title' => (string) $p->title, 'chars' => $p->char_count])->values()->all(),
            'durations' => self::DURATIONS,
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $data = $request->validate([
            'class_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'text_passage_id' => ['required', 'integer'],
            'duration_seconds' => ['required', 'integer', Rule::in(self::DURATIONS)],
            'min_accuracy' => ['required', 'numeric', 'min:50', 'max:100'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $classroom = Classroom::query()->whereKey((int) $data['class_id'])->firstOrFail();
        Gate::authorize('manage', $classroom);

        $passage = TextPassage::query()->where('status', 'active')->where('source', 'system')->whereKey((int) $data['text_passage_id'])->firstOrFail();
        $startsAt = CarbonImmutable::parse((string) $data['starts_at'])->utc();
        $endsAt = CarbonImmutable::parse((string) $data['ends_at'])->utc();

        if ($endsAt->lte(now())) {
            throw ValidationException::withMessages(['ends_at' => 'The competition must end in the future.']);
        }

        if ($startsAt->diffInDays($endsAt) > 31) {
            throw ValidationException::withMessages(['ends_at' => 'A competition can run for up to 31 days.']);
        }

        $competition = new Competition;
        $competition->forceFill([
            'class_id' => $classroom->id,
            'created_by' => $teacher->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'text_passage_id' => $passage->id,
            'duration_seconds' => (int) $data['duration_seconds'],
            'min_accuracy' => (float) $data['min_accuracy'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ])->save();

        $audit->record('competition.created', $competition, new: ['class_id' => $classroom->id], actor: $teacher);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Competition scheduled.']);

        return redirect()->route('teacher.competitions.show', $competition);
    }

    public function show(Competition $competition, FinishCompetitions $finisher): Response
    {
        Gate::authorize('manage', $competition);

        $finisher->finishIfDue($competition);
        $competition->load(['classroom', 'passage']);

        return Inertia::render('teacher/competitions/show', [
            'competition' => ClassroomPresenter::competition($competition),
            'standings' => ClassroomPresenter::standings($competition),
            'enrolled' => $competition->classroom->students()->count(),
        ]);
    }

    public function cancel(Competition $competition, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage', $competition);

        if ($competition->status !== 'scheduled') {
            return back()->withErrors(['competition' => 'Only a scheduled or running competition can be cancelled.']);
        }

        $competition->forceFill(['status' => 'cancelled'])->save();
        $audit->record('competition.cancelled', $competition);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Competition cancelled.']);

        return back();
    }
}
