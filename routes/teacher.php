<?php

use App\Http\Controllers\Teacher\AnnouncementController;
use App\Http\Controllers\Teacher\AssignmentController;
use App\Http\Controllers\Teacher\ClassImportController;
use App\Http\Controllers\Teacher\ClassroomController;
use App\Http\Controllers\Teacher\ClassStudentController;
use App\Http\Controllers\Teacher\CompetitionController;
use App\Http\Controllers\Teacher\ReportController;
use App\Http\Controllers\Teacher\StudentController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Teacher area
|--------------------------------------------------------------------------
|
| Every route that takes a class, assignment or competition checks the
| policy in the controller: teachers only ever see their own classes.
|
*/

Route::middleware(['auth', 'verified', 'can:teacher.access'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::get('/', TeacherDashboardController::class)->name('dashboard');

        Route::get('classes', [ClassroomController::class, 'index'])->name('classes');
        Route::post('classes', [ClassroomController::class, 'store'])->middleware('can:classes.manage')->name('classes.store');
        Route::get('classes/{classroom}', [ClassroomController::class, 'show'])->name('classes.show');
        Route::patch('classes/{classroom}', [ClassroomController::class, 'update'])->name('classes.update');
        Route::post('classes/{classroom}/archive', [ClassroomController::class, 'archive'])->name('classes.archive');
        Route::post('classes/{classroom}/join-code', [ClassroomController::class, 'regenerateCode'])->name('classes.join-code');
        Route::get('classes/{classroom}/report', [ReportController::class, 'classCsv'])->name('classes.report');

        Route::post('classes/{classroom}/students', [ClassStudentController::class, 'store'])
            ->middleware('throttle:20,60')
            ->name('classes.students.store');
        Route::get('classes/{classroom}/login-cards', [ClassStudentController::class, 'cards'])->name('classes.cards');
        Route::get('classes/{classroom}/import', [ClassImportController::class, 'show'])->name('classes.upload');
        Route::post('classes/{classroom}/import/preview', [ClassImportController::class, 'preview'])
            ->middleware('throttle:60,60')
            ->name('classes.upload.preview');
        Route::post('classes/{classroom}/import', [ClassImportController::class, 'store'])
            ->middleware('throttle:20,60')
            ->name('classes.upload.store');
        Route::post('classes/{classroom}/students/{student}/reset-password', [ClassStudentController::class, 'resetPassword'])
            ->middleware('throttle:30,60')
            ->name('classes.students.reset-password');
        Route::delete('classes/{classroom}/students/{student}', [ClassStudentController::class, 'destroy'])->name('classes.students.destroy');

        Route::post('classes/{classroom}/announcements', [AnnouncementController::class, 'store'])->name('classes.announcements.store');
        Route::delete('classes/{classroom}/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('classes.announcements.destroy');

        Route::get('students', [StudentController::class, 'index'])->name('students');
        Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');

        Route::middleware('can:assignments.manage')->group(function () {
            Route::get('assignments', [AssignmentController::class, 'index'])->name('assignments');
            Route::get('assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
            Route::post('assignments', [AssignmentController::class, 'store'])->name('assignments.store');
            Route::get('assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
            Route::patch('assignments/{assignment}/status', [AssignmentController::class, 'updateStatus'])->name('assignments.status');
            Route::get('assignments/{assignment}/report', [AssignmentController::class, 'export'])->name('assignments.report');
        });

        Route::middleware('can:competitions.manage')->group(function () {
            Route::get('competitions', [CompetitionController::class, 'index'])->name('competitions');
            Route::get('competitions/create', [CompetitionController::class, 'create'])->name('competitions.create');
            Route::post('competitions', [CompetitionController::class, 'store'])->name('competitions.store');
            Route::get('competitions/{competition}', [CompetitionController::class, 'show'])->name('competitions.show');
            Route::post('competitions/{competition}/cancel', [CompetitionController::class, 'cancel'])->name('competitions.cancel');
        });

        Route::get('reports', [ReportController::class, 'index'])->middleware('can:reports.download')->name('reports');
    });
