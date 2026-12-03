<?php

namespace App\Http\Controllers\Teacher;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AnnouncementController extends Controller
{
    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        /** @var User $teacher */
        $teacher = $request->user();

        $announcement = new Announcement;
        $announcement->forceFill([
            'class_id' => $classroom->id,
            'author_id' => $teacher->id,
            'body' => $data['body'],
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Announcement posted.']);

        return back();
    }

    public function destroy(Classroom $classroom, Announcement $announcement, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage', $classroom);
        abort_unless($announcement->class_id === $classroom->id, 404);

        $announcement->delete();
        $audit->record('class.announcement_deleted', $classroom);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Announcement deleted.']);

        return back();
    }
}
