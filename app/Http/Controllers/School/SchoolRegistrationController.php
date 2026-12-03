<?php

namespace App\Http\Controllers\School;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Domain\Schools\Actions\RegisterSchool;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SchoolRegistrationController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    public function create(): Response
    {
        return Inertia::render('auth/register-school');
    }

    public function store(Request $request, RegisterSchool $register): RedirectResponse
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+() -]+$/'],
            ...$this->profileRules(),
            'username' => $this->usernameRules(),
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Carbon::today()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'terms' => ['accepted'],
            'password' => $this->passwordRules(),
        ], [
            'date_of_birth.before_or_equal' => 'The person registering a school must be 18 or older.',
            'terms.accepted' => 'Please accept the Terms and Privacy Policy to continue.',
        ]);

        /** @var array{school_name: string, country: string, city?: string|null, phone?: string|null, name: string, username: string, email: string, password: string, date_of_birth: string, timezone?: string|null} $data */
        $admin = $register->handle($data);

        event(new Registered($admin));
        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('school.show');
    }
}
