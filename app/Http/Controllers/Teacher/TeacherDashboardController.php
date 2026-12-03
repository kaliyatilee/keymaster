<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Classrooms\ClassAnalytics;
use App\Domain\Classrooms\ClassroomPresenter;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherDashboardController extends Controller
{
    public function __invoke(Request $request, ClassAnalytics $analytics): Response
    {
        /** @var User $user */
        $user = $request->user();

        $classes = Classroom::query()->taughtBy($user)->whereNull('archived_at')->with('teacher.profile')->withCount('students')->orderBy('name')->get();
        $classIds = $classes->pluck('id');

        $needsPractice = [];
        $students = 0;
        $active = 0;

        foreach ($classes as $classroom) {
            $data = $analytics->forClass($classroom);
            $students += $data['summary']['enrolled'];
            $active += $data['summary']['activeThisWeek'];

            foreach ($data['students'] as $s) {
                if ($s['flags'] !== []) {
                    $needsPractice[] = ['id' => $s['id'], 'name' => $s['name'], 'className' => $classroom->name, 'flags' => $s['flags']];
                }
            }
        }

        return Inertia::render('teacher/dashboard', [
            'displayName' => $user->profile !== null ? $user->profile->display_name : $user->name,
            'stats' => [
                'classes' => $classes->count(),
                'students' => $students,
                'activeThisWeek' => $active,
            ],
            'classes' => $classes->map(fn (Classroom $c) => ClassroomPresenter::classroom($c, true))->values()->all(),
            'dueSoon' => Assignment::query()->whereIn('class_id', $classIds)->where('status', 'published')
                ->where('due_at', '>', now())->orderBy('due_at')->limit(5)->with(['classroom', 'lesson', 'passage'])->get()
                ->map(fn (Assignment $a) => ClassroomPresenter::assignment($a))->values()->all(),
            'competitions' => Competition::query()->whereIn('class_id', $classIds)->where('status', 'scheduled')
                ->where('ends_at', '>', now())->orderBy('starts_at')->limit(5)->with(['classroom', 'passage'])->get()
                ->map(fn (Competition $c) => ClassroomPresenter::competition($c))->values()->all(),
            'needsPractice' => array_slice($needsPractice, 0, 10),
        ]);
    }
}
