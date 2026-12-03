<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Classrooms\CsvReport;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $classes = Classroom::query()->taughtBy($teacher)->withCount('students')->orderByRaw('archived_at is not null')->orderBy('name')->get();

        return Inertia::render('teacher/reports/index', [
            'classes' => $classes->map(fn (Classroom $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'archived' => $c->isArchived(),
                'studentCount' => (int) $c->getAttribute('students_count'),
                'assignments' => $c->assignments()->where('status', '!=', 'draft')->orderByDesc('due_at')->get(['id', 'title'])
                    ->map(fn (Assignment $a) => ['id' => $a->id, 'title' => $a->title])->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function classCsv(Classroom $classroom, CsvReport $reports): StreamedResponse
    {
        Gate::authorize('manage', $classroom);
        Gate::authorize('reports.download');

        return $reports->classReport($classroom);
    }
}
