<?php

namespace App\Http\Controllers\School;

use App\Domain\Admin\AuditLogger;
use App\Domain\Billing\BillingPresenter;
use App\Domain\Billing\Entitlements;
use App\Domain\Schools\Actions\ManageSchoolTeachers;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The school administrator's page: school details, teachers and usage.
 */
class SchoolController extends Controller
{
    public function show(Request $request, Entitlements $entitlements): Response
    {
        $school = $this->school($request, $entitlements);

        $teachers = SchoolUser::query()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->with('user')
            ->get()
            ->sortBy(fn (SchoolUser $m) => [$m->role !== 'admin', $m->user->name])
            ->values()
            ->map(fn (SchoolUser $m) => [
                'id' => $m->user_id,
                'name' => $m->user->name,
                'username' => $m->user->username,
                'email' => $m->user->email,
                'role' => $m->role,
                'isOwner' => $m->user_id === $school->owner_id,
                'activated' => $m->user->email_verified_at !== null,
                'classes' => Classroom::query()->where('school_id', $school->id)->where('teacher_id', $m->user_id)->whereNull('archived_at')->count(),
            ])
            ->all();

        return Inertia::render('school/show', [
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'country' => $school->country,
                'city' => $school->city,
                'phone' => $school->phone,
                'contactEmail' => $school->contact_email,
            ],
            'teachers' => $teachers,
            'plan' => $entitlements->forSchool($school)->toArray(),
            'usage' => BillingPresenter::schoolUsage($school),
        ]);
    }

    public function update(Request $request, Entitlements $entitlements, AuditLogger $audit): RedirectResponse
    {
        $school = $this->school($request, $entitlements);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+() -]+$/'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);
        $data['country'] = strtoupper((string) $data['country']);

        $old = $school->only(array_keys($data));
        $school->fill($data)->save();
        $audit->record('school.updated', $school, old: $old, new: $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'School details saved.']);

        return back();
    }

    public function addTeacher(Request $request, Entitlements $entitlements, ManageSchoolTeachers $teachers): RedirectResponse
    {
        $school = $this->school($request, $entitlements);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $teacher = $teachers->add($school, $admin, (string) $data['name'], (string) $data['email']);

        Inertia::flash('toast', ['type' => 'success', 'message' => $teacher->wasRecentlyCreated
            ? "{$teacher->name} was added and emailed a link to choose a password."
            : "{$teacher->name} was added to the school."]);

        return back();
    }

    public function removeTeacher(Request $request, User $teacher, Entitlements $entitlements, ManageSchoolTeachers $teachers): RedirectResponse
    {
        $school = $this->school($request, $entitlements);

        /** @var User $admin */
        $admin = $request->user();
        $teachers->remove($school, $admin, $teacher);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$teacher->name} was removed. Their classes moved to the school owner."]);

        return back();
    }

    private function school(Request $request, Entitlements $entitlements): School
    {
        /** @var User $user */
        $user = $request->user();

        return $entitlements->adminSchoolOf($user) ?? abort(403, 'Only school administrators can manage the school.');
    }
}
