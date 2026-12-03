<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Classrooms\ClassAnalytics;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    /**
     * Every student across the teacher's active classes, with the same
     * figures as the class page.
     */
    public function index(Request $request, ClassAnalytics $analytics): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $classes = Classroom::query()->taughtBy($teacher)->whereNull('archived_at')->orderBy('name')->get();
        $rows = [];

        foreach ($classes as $classroom) {
            foreach ($analytics->forClass($classroom)['students'] as $student) {
                $rows[] = $student + ['classId' => $classroom->id, 'className' => $classroom->name];
            }
        }

        return Inertia::render('teacher/students/index', ['students' => $rows]);
    }

    public function show(Request $request, User $student): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $classes = Classroom::query()
            ->taughtBy($teacher)
            ->whereHas('members', fn ($q) => $q->where('user_id', $student->id)->where('role', 'student')->where('status', 'active'))
            ->orderBy('name')
            ->get(['id', 'name']);

        abort_if($classes->isEmpty() && ! $teacher->hasPermission('users.manage'), 404);

        $attempts = DB::table('typing_attempts')
            ->where('user_id', $student->id)
            ->where('validation_status', 'valid')
            ->where('completed', true)
            ->orderByDesc('ended_at')
            ->limit(30)
            ->get(['id', 'context_type', 'net_wpm', 'accuracy', 'ended_at', 'missed_keys']);

        $missed = [];

        foreach ($attempts as $attempt) {
            $keys = json_decode((string) $attempt->missed_keys, true);

            foreach (is_array($keys) ? $keys : [] as $key => $count) {
                $missed[(string) $key] = ($missed[(string) $key] ?? 0) + (int) $count;
            }
        }

        arsort($missed);

        return Inertia::render('teacher/students/show', [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'username' => $student->username,
                'schoolManaged' => $student->isSchoolManaged(),
                'lastLoginAt' => $student->last_login_at?->toISOString(),
            ],
            'classes' => $classes->map(fn (Classroom $c) => ['id' => $c->id, 'name' => $c->name])->values()->all(),
            'attempts' => $attempts->reverse()->values()->map(fn (object $a) => [
                'id' => (int) $a->id,
                'context' => (string) $a->context_type,
                'netWpm' => (float) $a->net_wpm,
                'accuracy' => $a->accuracy !== null ? (float) $a->accuracy : null,
                'endedAt' => CarbonImmutable::parse((string) $a->ended_at)->toISOString(),
            ])->all(),
            'weakKeys' => array_slice(array_map(fn ($k, $c) => ['key' => (string) $k, 'misses' => $c], array_keys($missed), $missed), 0, 8),
            'lessonsPassed' => DB::table('lesson_progress')->where('user_id', $student->id)->where('status', 'passed')->count(),
        ]);
    }
}
