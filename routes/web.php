<?php

use App\Http\Controllers\Auth\ForcedPasswordController;
use App\Http\Controllers\Auth\ParentalConsentController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\PaymentReturnController;
use App\Http\Controllers\Billing\PaymentStatusController;
use App\Http\Controllers\Certificates\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Gamification\LeaderboardController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PricingController;
use App\Http\Controllers\School\SchoolController;
use App\Http\Controllers\School\SchoolRegistrationController;
use App\Http\Controllers\Teacher\StartTeachingController;
use App\Http\Controllers\Typing\CourseController;
use App\Http\Controllers\Typing\TypingTestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'home'])->name('home');

Route::name('pages.')->group(function () {
    Route::get('about', [PageController::class, 'about'])->name('about');
    Route::get('courses', [CourseController::class, 'index'])->name('courses');
    Route::get('typing-test', TypingTestController::class)->name('typing-test');
    Route::get('leaderboard', LeaderboardController::class)->name('leaderboard');
    Route::get('privacy', [PageController::class, 'privacy'])->name('privacy');
    Route::get('terms', [PageController::class, 'terms'])->name('terms');
    Route::get('pricing', PricingController::class)->name('pricing');
});

Route::get('courses/{course}', [CourseController::class, 'show'])->name('courses.show');

// Public certificate verification (linked from the certificate's QR code).
Route::get('verify/{certificate}', [CertificateController::class, 'verify'])
    ->where('certificate', '[A-Z0-9]{10}')
    ->name('certificates.verify');

// Schools sign themselves up; the first user becomes the school administrator.
Route::middleware('guest')->group(function () {
    Route::get('schools/register', [SchoolRegistrationController::class, 'create'])->name('schools.register');
    Route::post('schools/register', [SchoolRegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('schools.register.store');
});

/*
|--------------------------------------------------------------------------
| Payment gateway returns
|--------------------------------------------------------------------------
|
| No login needed (the payer's session may have expired at the gateway):
| the payment UUID is unguessable and every result is confirmed with the
| gateway's API. Paynow's server-to-server update is exempt from CSRF.
|
*/

Route::prefix('billing')->name('billing.')->middleware('throttle:30,1')->group(function () {
    Route::get('paypal/{payment}/return', [PaymentReturnController::class, 'paypalReturn'])->name('paypal.return');
    Route::get('paypal/{payment}/cancel', [PaymentReturnController::class, 'paypalCancel'])->name('paypal.cancel');
    Route::get('paynow/{payment}/return', [PaymentReturnController::class, 'paynowReturn'])->name('paynow.return');
    Route::post('paynow/{payment}/result', [PaymentReturnController::class, 'paynowResult'])->name('paynow.result');
});

/*
|--------------------------------------------------------------------------
| Parental consent
|--------------------------------------------------------------------------
|
| The guardian's link works without signing in; the token is single-use
| and stored only as a SHA-256 hash.
|
*/

Route::get('consent/{token}', [ParentalConsentController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('consent.show');
Route::post('consent/{token}', [ParentalConsentController::class, 'respond'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:10,1')
    ->name('consent.respond');

Route::middleware('auth')->group(function () {
    Route::get('account/pending', [ParentalConsentController::class, 'pending'])->name('consent.pending');
    Route::post('account/pending/resend', [ParentalConsentController::class, 'resend'])
        ->middleware('throttle:3,60')
        ->name('consent.resend');
});

/*
|--------------------------------------------------------------------------
| Home after sign-in: sends each role to its own dashboard
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Adults can start teaching without approval (free plan limits apply).
    Route::post('teach', StartTeachingController::class)->middleware('throttle:10,1')->name('teaching.start');

    Route::middleware('can:teacher.access')->group(function () {
        Route::get('billing', [BillingController::class, 'index'])->name('billing');
        Route::post('billing/checkout', [BillingController::class, 'checkout'])->middleware('throttle:10,1')->name('billing.checkout');
    });
    Route::get('billing/payments/{payment}', [BillingController::class, 'receipt'])->name('billing.receipt');
    Route::post('billing/payments/{payment}/status', PaymentStatusController::class)->middleware('throttle:30,1')->name('billing.status');

    Route::get('school', [SchoolController::class, 'show'])->name('school.show');
    Route::patch('school', [SchoolController::class, 'update'])->name('school.update');
    Route::post('school/teachers', [SchoolController::class, 'addTeacher'])->middleware('throttle:30,60')->name('school.teachers.store');
    Route::delete('school/teachers/{teacher}', [SchoolController::class, 'removeTeacher'])->name('school.teachers.destroy');

    Route::middleware('can:practice.use')->group(function () {
        Route::get('certificates', [CertificateController::class, 'index'])->name('certificates');
        Route::get('certificates/test', [CertificateController::class, 'test'])->name('certificates.test');
        Route::post('certificates/checkout', [CertificateController::class, 'checkout'])->middleware('throttle:10,1')->name('certificates.checkout');
    });
});

// One-time passwords from a teacher must be replaced at first sign-in.
Route::middleware('auth')->group(function () {
    Route::get('account/password', [ForcedPasswordController::class, 'show'])->name('password.change');
    Route::put('account/password', [ForcedPasswordController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.change.update');
});

require __DIR__.'/settings.php';
