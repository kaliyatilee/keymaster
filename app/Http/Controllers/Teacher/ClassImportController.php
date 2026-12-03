<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Billing\Entitlements;
use App\Domain\Classrooms\Actions\CreateManagedStudents;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Domain\Classrooms\StudentImport;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Create student logins from an Excel or CSV file: upload, preview, confirm.
 */
class ClassImportController extends Controller
{
    public function show(Classroom $classroom, Entitlements $entitlements): Response
    {
        Gate::authorize('manage', $classroom);
        $classroom->load('teacher.profile');

        return Inertia::render('teacher/classes/import', [
            'classroom' => ClassroomPresenter::classroom($classroom),
            'maxRows' => StudentImport::MAX_ROWS,
            'managedAllowed' => $entitlements->forClassroom($classroom)->allows('managed_accounts'),
        ]);
    }

    public function preview(Request $request, Classroom $classroom, StudentImport $import): JsonResponse
    {
        Gate::authorize('manage', $classroom);

        return response()->json($import->analyse($classroom, $this->rows($request)));
    }

    public function store(Request $request, Classroom $classroom, StudentImport $import, CreateManagedStudents $create): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $request->validate(['school_consent' => ['accepted']], [
            'school_consent.accepted' => 'Please confirm your school has permission to create accounts for these students.',
        ]);

        $analysis = $import->analyse($classroom, $this->rows($request));

        if ($analysis['summary']['errors'] > 0) {
            throw ValidationException::withMessages(['rows' => 'Some rows have problems. Fix or remove them, then try again.']);
        }

        /** @var User $teacher */
        $teacher = $request->user();

        $cards = $create->handle($teacher, $classroom, array_map(
            fn (array $row) => ['name' => $row['name'], 'username' => $row['username']],
            $analysis['rows'],
        ), 'rows');

        return redirect()->route('teacher.classes.cards', $classroom)->with('login_cards', $cards);
    }

    /**
     * @return list<array{line: int, name: string, username: string|null}>
     */
    private function rows(Request $request): array
    {
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:'.StudentImport::MAX_ROWS],
            'rows.*.line' => ['required', 'integer', 'min:1'],
            'rows.*.name' => ['present', 'nullable', 'string', 'max:300'],
            'rows.*.username' => ['nullable', 'string', 'max:60'],
        ], [
            'rows.max' => 'Import up to '.StudentImport::MAX_ROWS.' students at a time.',
        ]);

        /** @var list<array{line: int|string, name: string|null, username?: string|null}> $rows */
        $rows = $data['rows'];

        return array_values(array_map(fn (array $row) => [
            'line' => (int) $row['line'],
            'name' => (string) ($row['name'] ?? ''),
            'username' => isset($row['username']) ? (string) $row['username'] : null,
        ], $rows));
    }
}
