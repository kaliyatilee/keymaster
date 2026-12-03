<?php

use App\Domain\Billing\SubscriptionManager;
use App\Domain\Challenges\ChallengeScheduler;
use App\Domain\Classrooms\Actions\FinishCompetitions;
use App\Models\TypingAttemptLog;
use App\Models\TypingSession;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Unused typing sessions are only tickets; remove them once expired.
Schedule::call(function () {
    TypingSession::query()
        ->whereNull('consumed_at')
        ->where('expires_at', '<', now()->subDay())
        ->delete();
})->daily()->name('typing:prune-unused-sessions')->withoutOverlapping();

// Keystroke logs are kept 90 days (see the Privacy Policy).
Schedule::call(function () {
    TypingAttemptLog::query()->where('created_at', '<', now()->subDays(90))->delete();
})->daily()->name('typing:prune-keystroke-logs')->withoutOverlapping();

// Make sure today's, this week's and this month's challenges exist.
Schedule::call(fn () => app(ChallengeScheduler::class)->ensureCurrent())
    ->hourly()
    ->name('challenges:ensure-current')
    ->withoutOverlapping();

// Close class competitions after their window and store final ranks.
Schedule::call(fn () => app(FinishCompetitions::class)->due())
    ->everyFiveMinutes()
    ->name('competitions:finish-due')
    ->withoutOverlapping();

// Prepaid plans: expire finished ones and remind payers 7 days before.
Schedule::call(fn () => app(SubscriptionManager::class)->expireFinished())
    ->hourly()
    ->name('billing:expire-subscriptions')
    ->withoutOverlapping();

Schedule::call(fn () => app(SubscriptionManager::class)->sendReminders())
    ->dailyAt('07:00')
    ->name('billing:renewal-reminders')
    ->withoutOverlapping();
