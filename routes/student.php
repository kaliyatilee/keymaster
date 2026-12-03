<?php

use App\Http\Controllers\Classroom\StudentClassController;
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
| Practice, lessons, history, challenges and achievements, then classes.
| Class pages check the policy: only members (and the class's teachers)
| can open a class, its assignments or its competitions.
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
});

Route::middleware(['auth', 'verified', 'can:classes.join'])->group(function () {
    Route::get('classes', [StudentClassController::class, 'index'])->name('classes');
    Route::post('classes/join', [StudentClassController::class, 'join'])
        ->middleware('throttle:10,60')
        ->name('classes.join');
    Route::get('classes/{classroom}', [StudentClassController::class, 'show'])->name('classes.show');
    Route::delete('classes/{classroom}/membership', [StudentClassController::class, 'leave'])->name('classes.leave');
    Route::get('assignments/{assignment}', [StudentClassController::class, 'assignment'])->name('assignments.show');
    Route::get('competitions/{competition}', [StudentClassController::class, 'competition'])->name('competitions.show');
});
