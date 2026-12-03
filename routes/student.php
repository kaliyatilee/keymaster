<?php

use App\Http\Controllers\ComingSoonController;
use App\Http\Controllers\Gamification\AchievementController;
use App\Http\Controllers\Gamification\ChallengeController;
use App\Http\Controllers\Typing\AttemptHistoryController;
use App\Http\Controllers\Typing\LessonController;
use App\Http\Controllers\Typing\PracticeController;
use App\Http\Controllers\Typing\TypingAttemptController;
use App\Http\Controllers\Typing\TypingSessionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Student area
|--------------------------------------------------------------------------
|
| Features scheduled for later phases render an honest "coming soon" page
| so navigation works end to end without pretending the feature exists.
|
*/

Route::middleware(['auth', 'verified', 'can:practice.use'])->group(function () {
    Route::get('practice', [PracticeController::class, 'index'])->name('practice');
    Route::get('practice/custom', [PracticeController::class, 'custom'])->name('practice.custom');
    Route::get('practice/test/{duration}', [PracticeController::class, 'test'])
        ->whereNumber('duration')
        ->name('practice.test');
    Route::get('practice/{mode}', [PracticeController::class, 'show'])
        ->where('mode', '[a-z_]+')
        ->name('practice.mode');

    Route::get('courses/{course}/lessons/{lesson}', [LessonController::class, 'show'])
        ->scopeBindings()
        ->name('lessons.show');

    Route::get('history', [AttemptHistoryController::class, 'index'])->name('history');

    Route::post('typing-sessions', [TypingSessionController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('typing-sessions.store');
    Route::post('typing-sessions/{session}/attempt', [TypingAttemptController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('typing-sessions.attempt');

    Route::get('challenges', [ChallengeController::class, 'index'])->name('challenges');
    Route::get('challenges/{challenge}', [ChallengeController::class, 'show'])->name('challenges.show');
    Route::get('achievements', [AchievementController::class, 'index'])->name('achievements');
    Route::get('classes', ComingSoonController::class)
        ->defaults('feature', 'student-classes')->name('classes');
});
