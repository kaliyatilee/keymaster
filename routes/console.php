<?php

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
