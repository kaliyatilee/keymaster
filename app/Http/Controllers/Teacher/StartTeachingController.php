<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Identity\Actions\BecomeTeacher;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StartTeachingController extends Controller
{
    public function __invoke(Request $request, BecomeTeacher $becomeTeacher): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $becomeTeacher->handle($user);
        $user->flushPermissionCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'You can now create a class. The free plan includes one class of up to 5 students.']);

        return redirect()->route('teacher.classes');
    }
}
