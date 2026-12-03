<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ForcedPasswordController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->password_change_required) {
            return redirect()->route($user->homeRouteName());
        }

        return Inertia::render('auth/change-password', ['username' => $user->username]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', Password::default(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'That is not the password from your login card.',
            'password.different' => 'Choose a password that is different from the one on your card.',
        ]);

        $user->forceFill(['password' => $data['password'], 'password_change_required' => false])->save();
        $audit->record('auth.password_changed_after_reset', $user, actor: $user);

        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Your new password is saved.']);

        return redirect()->route($user->homeRouteName());
    }
}
