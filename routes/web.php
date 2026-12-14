<?php

use App\Http\Controllers\Frontend\AdmissionController;
use App\Http\Controllers\Frontend\AuthController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\StudentController;
use App\Http\Controllers\Frontend\TeacherController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\PaymentController; // Add this
use App\Http\Controllers\Teacher\AttendanceController;
use App\Http\Controllers\Teacher\ExamController;
use App\Http\Controllers\Teacher\ProfileController;
use App\Http\Controllers\Teacher\ResultController;
use App\Http\Controllers\Teacher\SubjectController;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// Home & About
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/feature', [PageController::class, 'feature'])->name('feature');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

// School Routes
Route::get('/schools', [PageController::class, 'schools'])->name('frontend.schools');
Route::get('/schools/{id}', [PageController::class, 'schoolDetail'])->name('frontend.school.detail');

Route::get('/admission', [AdmissionController::class, 'showForm'])->name('register');
Route::post('/admission', [AdmissionController::class, 'submit'])->name('admission.request.submit');

// Google login
Route::get('/auth/google', [AuthController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [AuthController::class, 'Callback'])->name('google.callback');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', [AuthController::class, 'showForgetPasswordForm'])->name('password.request');

Route::get('/internal/reset-admin-password', function () {
    $secret = (string) env('ADMIN_RESET_SECRET', '');

    if ($secret === '' || ! hash_equals($secret, (string) request('secret', ''))) {
        abort(404);
    }

    $email = (string) request('email', '');
    $password = (string) request('password', '');

    if ($email === '' || strlen($password) < 8) {
        return response('Provide email and password (min 8 chars).', 422);
    }

    $user = User::query()
        ->where('email', $email)
        ->whereIn('role', ['school_admin', 'super_admin'])
        ->first();

    if (! $user) {
        return response('Admin user not found.', 404);
    }

    $user->password = Hash::make($password);
    $user->save();

    return response('Password updated for '.$user->email.'. Now remove ADMIN_RESET_SECRET from Render.', 200);
});
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

/*
|--------------------------------------------------------------------------
| Student Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [StudentController::class, 'profile'])->name('profile');
    Route::get('/subjects', [StudentController::class, 'subjects'])->name('subjects');
    Route::get('/results', [StudentController::class, 'results'])->name('results');
    Route::get('/fees', [StudentController::class, 'fees'])->name('fees');
    Route::get('/notices', [StudentController::class, 'notices'])->name('notices');
    Route::patch('/profile/photo', [StudentController::class, 'updateProfilePhoto'])->name('profile.photo.update');
    Route::patch('/profile/password', [StudentController::class, 'updatePassword'])->name('password.update');
    Route::get('/timetable', [StudentController::class, 'timetable'])->name('timetable');
    Route::get('/attendance', [StudentAttendanceController::class, 'index'])->name('attendance');

    // Khalti Payment Routes - Add these
    Route::get('/fees/pay/{fee}', [PaymentController::class, 'initiate'])->name('fees.pay');
    Route::get('/student/khalti/callback', [PaymentController::class, 'callback'])->name('khalti.callback');
    Route::get('/khalti/verify', [PaymentController::class, 'verifyPayment'])->name('khalti.verify');
    Route::post('/khalti/webhook', [PaymentController::class, 'webhook'])->name('khalti.webhook');
    Route::post('/khalti/check-status', [PaymentController::class, 'checkPaymentStatus'])->name('khalti.check');
});

/*
|--------------------------------------------------------------------------
| Teacher Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/dashboard', [TeacherController::class, 'dashboard'])->name('dashboard');

    Route::get('/fees', [TeacherController::class, 'fees'])->name('fees.index');
    Route::get('/notices', [TeacherController::class, 'notices'])->name('notices.index');

    Route::get('/results', [ResultController::class, 'index'])->name('results.index');
    Route::post('/results/{examSubject}', [ResultController::class, 'store'])->name('results.store');

    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');

    Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/{section}', [AttendanceController::class, 'store'])->name('attendance.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
