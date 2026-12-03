<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Classrooms\Actions\CreateManagedStudents;
use App\Domain\Classrooms\Actions\ManageMembership;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassStudentController extends Controller
{
    public const MAX_PER_BATCH = 40;

    /**
     * Creates school-managed accounts from a list of names (one per line).
     * The one-time passwords are shown once, on the login-cards page.
     */
    public function store(Request $request, Classroom $classroom, CreateManagedStudents $create): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $data = $request->validate([
            'names' => ['required', 'string', 'max:4000'],
            'school_consent' => ['accepted'],
        ], [
            'school_consent.accepted' => 'Please confirm your school has permission to create accounts for these students.',
        ]);

        $names = array_values(array_unique(array_filter(array_map(
            fn (string $line) => mb_substr(trim((string) preg_replace('/\s+/u', ' ', $line)), 0, 100),
            preg_split('/\R/u', (string) $data['names']) ?: [],
        ), fn (string $n) => $n !== '')));

        if ($names === []) {
            return back()->withErrors(['names' => 'Enter at least one name, one per line.']);
        }

        if (count($names) > self::MAX_PER_BATCH) {
            return back()->withErrors(['names' => 'Add up to '.self::MAX_PER_BATCH.' students at a time.']);
        }

        /** @var User $teacher */
        $teacher = $request->user();

        $cards = $create->handle($teacher, $classroom, $names);

        return redirect()->route('teacher.classes.cards', $classroom)->with('login_cards', $cards);
    }

    public function cards(Request $request, Classroom $classroom): Response|RedirectResponse
    {
        Gate::authorize('manage', $classroom);
        $classroom->load('teacher.profile');

        $cards = $request->session()->get('login_cards');

        if (! is_array($cards) || $cards === []) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Login cards are shown only once. Reset a student\'s password to print a new card.']);

            return redirect()->route('teacher.classes.show', $classroom);
        }

        return Inertia::render('teacher/classes/login-cards', [
            'classroom' => ClassroomPresenter::classroom($classroom),
            'cards' => array_values($cards),
            'loginUrl' => route('login'),
        ]);
    }

    public function resetPassword(Request $request, Classroom $classroom, User $student, CreateManagedStudents $create): RedirectResponse
    {
        Gate::authorize('manage', $classroom);
        abort_unless($classroom->hasStudent($student), 404);

        if (! $student->isSchoolManaged()) {
            return back()->withErrors(['student' => 'Only school-managed accounts can be reset by a teacher. This student can use "Forgot password".']);
        }

        /** @var User $teacher */
        $teacher = $request->user();

        $password = $create->resetPassword($teacher, $student);

        return redirect()->route('teacher.classes.cards', $classroom)->with('login_cards', [
            ['name' => $student->name, 'username' => $student->username, 'password' => $password],
        ]);
    }

    public function destroy(Request $request, Classroom $classroom, User $student, ManageMembership $membership): RedirectResponse
    {
        Gate::authorize('manage', $classroom);
        abort_unless($classroom->hasStudent($student), 404);

        /** @var User $teacher */
        $teacher = $request->user();

        $membership->remove($teacher, $classroom, $student);

        Inertia::flash('toast', ['type' => 'success', 'message' => $student->name.' was removed from the class.']);

        return back();
    }
}
