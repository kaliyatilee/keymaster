<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Admin\AuditLogger;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Domain\Classrooms\CsvReport;
use App\Domain\Content\TextNormaliser;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\TextPassage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $assignments = Assignment::query()
            ->whereIn('class_id', Classroom::query()->taughtBy($teacher)->select('id'))
            ->with(['classroom', 'lesson', 'passage'])
            ->orderByDesc('due_at')
            ->limit(200)
            ->get()
            ->map(fn (Assignment $a) => ClassroomPresenter::assignment($a))
            ->all();

        return Inertia::render('teacher/assignments/index', [
            'assignments' => $assignments,
            'hasClasses' => Classroom::query()->taughtBy($teacher)->whereNull('archived_at')->exists(),
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        return Inertia::render('teacher/assignments/create', [
            'classes' => $this->classOptions($teacher),
            'selectedClassId' => $request->integer('class') ?: null,
            'courses' => Course::query()->published()->orderBy('sort_order')
                ->with(['lessons' => fn ($q) => $q->published()->orderBy('sort_order')])
                ->get()
                ->map(fn (Course $c) => [
                    'title' => $c->title,
                    'lessons' => $c->lessons->map(fn (Lesson $l) => ['id' => $l->id, 'title' => $l->title])->values()->all(),
                ])->all(),
            'passages' => $this->passageOptions($teacher),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $data = $request->validate([
            'class_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'content_type' => ['required', Rule::in(['lesson', 'passage', 'custom'])],
            'lesson_id' => ['required_if:content_type,lesson', 'nullable', 'integer'],
            'text_passage_id' => ['required_if:content_type,passage', 'nullable', 'integer'],
            'custom_text' => ['required_if:content_type,custom', 'nullable', 'string', 'min:20', 'max:3000'],
            'time_limit_seconds' => ['nullable', 'integer', 'min:15', 'max:1800'],
            'target_wpm' => ['required', 'integer', 'min:0', 'max:200'],
            'min_accuracy' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'opens_at' => ['required', 'date'],
            'due_at' => ['required', 'date', 'after:opens_at'],
            'allow_late' => ['boolean'],
            'publish' => ['boolean'],
        ]);

        $classroom = Classroom::query()->whereKey((int) $data['class_id'])->firstOrFail();
        Gate::authorize('manage', $classroom);

        $lessonId = null;
        $passageId = null;

        switch ($data['content_type']) {
            case 'lesson':
                $lessonId = Lesson::query()->published()->whereKey((int) $data['lesson_id'])->firstOrFail()->id;
                break;
            case 'passage':
                $passageId = $this->passageQuery($teacher)->whereKey((int) $data['text_passage_id'])->firstOrFail()->id;
                break;
            default:
                $passageId = $this->customPassage($teacher, (string) $data['custom_text'], (string) $data['title'])->id;
        }

        $assignment = DB::transaction(function () use ($data, $classroom, $teacher, $lessonId, $passageId) {
            $assignment = new Assignment;
            $assignment->forceFill([
                'class_id' => $classroom->id,
                'created_by' => $teacher->id,
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?? null,
                'lesson_id' => $lessonId,
                'text_passage_id' => $passageId,
                'time_limit_seconds' => $data['time_limit_seconds'] ?? null,
                'target_wpm' => (int) $data['target_wpm'],
                'min_accuracy' => (float) $data['min_accuracy'],
                'max_attempts' => $data['max_attempts'] ?? null,
                'opens_at' => CarbonImmutable::parse((string) $data['opens_at'])->utc(),
                'due_at' => CarbonImmutable::parse((string) $data['due_at'])->utc(),
                'allow_late' => (bool) ($data['allow_late'] ?? true),
                'status' => ($data['publish'] ?? false) ? 'published' : 'draft',
            ])->save();

            return $assignment;
        });

        $audit->record('assignment.created', $assignment, new: ['class_id' => $classroom->id, 'status' => $assignment->status], actor: $teacher);

        Inertia::flash('toast', ['type' => 'success', 'message' => $assignment->status === 'published' ? 'Assignment published.' : 'Draft saved. Publish it when you are ready.']);

        return redirect()->route('teacher.assignments.show', $assignment);
    }

    public function show(Assignment $assignment): Response
    {
        Gate::authorize('manage', $assignment);
        $assignment->load(['classroom', 'lesson', 'passage']);

        $rows = DB::table('class_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->leftJoin('assignment_submissions as s', function ($join) use ($assignment) {
                $join->on('s.user_id', '=', 'u.id')->where('s.assignment_id', '=', $assignment->id);
            })
            ->where('cm.class_id', $assignment->class_id)
            ->where('cm.role', 'student')
            ->where('cm.status', 'active')
            ->whereNull('u.deleted_at')
            ->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.username', 's.status', 's.attempts_count', 's.best_net_wpm', 's.best_accuracy', 's.met_target_at', 's.last_submitted_at'])
            ->map(fn (object $r) => [
                'userId' => (int) $r->id,
                'name' => (string) $r->name,
                'username' => (string) $r->username,
                'status' => $r->status !== null ? (string) $r->status : 'not_started',
                'attempts' => (int) ($r->attempts_count ?? 0),
                'bestWpm' => $r->best_net_wpm !== null ? (float) $r->best_net_wpm : null,
                'bestAccuracy' => $r->best_accuracy !== null ? (float) $r->best_accuracy : null,
                'metTargetAt' => $r->met_target_at !== null ? CarbonImmutable::parse((string) $r->met_target_at)->toISOString() : null,
                'lastSubmittedAt' => $r->last_submitted_at !== null ? CarbonImmutable::parse((string) $r->last_submitted_at)->toISOString() : null,
            ])->all();

        $met = count(array_filter($rows, fn (array $r) => in_array($r['status'], ['met_target', 'late'], true)));

        return Inertia::render('teacher/assignments/show', [
            'assignment' => ClassroomPresenter::assignment($assignment),
            'submissions' => $rows,
            'completion' => ['met' => $met, 'total' => count($rows)],
        ]);
    }

    public function updateStatus(Request $request, Assignment $assignment, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        $data = $request->validate(['status' => ['required', Rule::in(['published', 'closed'])]]);

        if ($data['status'] === 'published' && $assignment->status === 'closed') {
            throw ValidationException::withMessages(['status' => 'A closed assignment cannot be reopened. Create a new one instead.']);
        }

        $old = $assignment->status;
        $assignment->forceFill(['status' => $data['status']])->save();
        $audit->record('assignment.status_changed', $assignment, old: ['status' => $old], new: ['status' => $assignment->status]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $assignment->status === 'published' ? 'Assignment published.' : 'Assignment closed.']);

        return back();
    }

    public function export(Assignment $assignment, CsvReport $reports): StreamedResponse
    {
        Gate::authorize('manage', $assignment);
        Gate::authorize('reports.download');

        return $reports->assignmentReport($assignment);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function classOptions(User $teacher): array
    {
        return array_values(Classroom::query()->taughtBy($teacher)->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])
            ->map(fn (Classroom $c) => ['id' => $c->id, 'name' => $c->name])->all());
    }

    /**
     * @return list<array{id: int, title: string, chars: int, mine: bool}>
     */
    private function passageOptions(User $teacher): array
    {
        return array_values($this->passageQuery($teacher)->whereNotNull('title')->orderBy('source')->orderBy('title')->limit(200)->get()
            ->map(fn (TextPassage $p) => ['id' => $p->id, 'title' => (string) $p->title, 'chars' => $p->char_count, 'mine' => $p->owner_id === $teacher->id])
            ->all());
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<TextPassage>
     */
    private function passageQuery(User $teacher): \Illuminate\Database\Eloquent\Builder
    {
        return TextPassage::query()
            ->where('status', 'active')
            ->where(fn ($q) => $q->where('source', 'system')->orWhere(fn ($q) => $q->where('source', 'teacher')->where('owner_id', $teacher->id)));
    }

    private function customPassage(User $teacher, string $text, string $title): TextPassage
    {
        $body = TextNormaliser::normalise($text);

        if (mb_strlen($body) < 20) {
            throw ValidationException::withMessages(['custom_text' => 'The text must be at least 20 characters after cleaning up.']);
        }

        return TextPassage::query()->firstOrCreate(
            ['source' => 'teacher', 'owner_id' => $teacher->id, 'checksum' => hash('sha256', $body)],
            ['title' => mb_substr($title, 0, 150), 'language' => 'en', 'body' => $body, 'char_count' => mb_strlen($body), 'status' => 'active'],
        );
    }
}
