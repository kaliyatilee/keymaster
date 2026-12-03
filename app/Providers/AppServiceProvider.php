<?php

namespace App\Providers;

use App\Domain\Classrooms\Listeners\RecordClassroomResult;
use App\Domain\Gamification\ApplyGamification;
use App\Domain\Identity\Listeners\AutoApproveTeacherByDomain;
use App\Domain\Identity\Listeners\RecordLastLogin;
use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Domain\Typing\Listeners\UpdateLessonProgress;
use App\Domain\Typing\Listeners\UpdateUserStatistics;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureEvents();
    }

    /**
     * Permissions come from the user's roles (roles -> permissions tables).
     * Ownership rules ("is this my class?") are checked in Policies, which
     * still run when no permission matches.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasPermission($ability) ? true : null;
        });
    }

    protected function configureEvents(): void
    {
        Event::listen(Login::class, RecordLastLogin::class);
        Event::listen(Verified::class, AutoApproveTeacherByDomain::class);
        Event::listen(TypingAttemptRecorded::class, UpdateLessonProgress::class);
        Event::listen(TypingAttemptRecorded::class, UpdateUserStatistics::class);
        Event::listen(TypingAttemptRecorded::class, RecordClassroomResult::class);
        // Must run after progress and statistics: it reads both.
        Event::listen(TypingAttemptRecorded::class, ApplyGamification::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
