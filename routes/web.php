<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PatientController as AdminPatientController;
use App\Http\Controllers\Admin\ReminderController as AdminReminderController;
use App\Http\Controllers\Admin\ScheduleChangeController as AdminScheduleChangeController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\PatientAuthController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\HistoryController as PatientHistoryController;
use App\Http\Controllers\Patient\ScheduleChangeController as PatientScheduleChangeController;
use App\Http\Controllers\Patient\ScheduleController as PatientScheduleController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePatient;
use Illuminate\Support\Facades\Route;

// Middleware dipanggil lewat nama class, jadi bootstrap/app.php tidak perlu diubah.

Route::prefix('admin')->name('admin.')->controller(AdminAuthController::class)->group(function () {
    Route::get('login', 'showLogin')->name('login');
    Route::get('auth/google', 'redirect')->name('google.redirect');
    Route::get('auth/google/callback', 'callback')->name('google.callback');
    Route::post('logout', 'logout')->middleware(EnsureAdmin::class)->name('logout');
});

Route::name('patient.')->controller(PatientAuthController::class)->group(function () {
    Route::get('login', 'showLogin')->name('login');
    Route::post('login', 'login')->name('login.submit');
    Route::post('logout', 'logout')->middleware(EnsurePatient::class)->name('logout');
});

Route::prefix('admin')->name('admin.')->middleware(EnsureAdmin::class)->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('patients', [AdminPatientController::class, 'index'])->name('patients.index');
    Route::post('patients', [AdminPatientController::class, 'store'])->name('patients.store');
    Route::put('patients/{patient}', [AdminPatientController::class, 'update'])
        ->whereNumber('patient')
        ->name('patients.update');
    Route::patch('patients/{patient}/account', [AdminPatientController::class, 'account'])
        ->whereNumber('patient')
        ->name('patients.account');
    Route::delete('patients/{patient}', [AdminPatientController::class, 'destroy'])
        ->whereNumber('patient')
        ->name('patients.destroy');

    Route::get('schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
    Route::get('schedules/data', [AdminScheduleController::class, 'data'])->name('schedules.data');
    Route::post('schedules', [AdminScheduleController::class, 'store'])->name('schedules.store');
    Route::put('schedules/{schedule}', [AdminScheduleController::class, 'update'])
        ->whereNumber('schedule')
        ->name('schedules.update');
    Route::patch('schedules/{schedule}/cancel', [AdminScheduleController::class, 'cancel'])
        ->whereNumber('schedule')
        ->name('schedules.cancel');
    Route::patch('schedules/{schedule}/complete', [AdminScheduleController::class, 'complete'])
        ->whereNumber('schedule')
        ->name('schedules.complete');

    // Permintaan yang ditarik pasien sudah tidak ada, jadi admin diberi pesan, bukan halaman 404.
    $withdrawn = fn () => redirect()->route('admin.schedules.index')->with('error', 'Permintaan ini sudah ditarik pasien.');

    Route::patch('requests/{changeRequest}/approve', [AdminScheduleChangeController::class, 'approve'])
        ->whereNumber('changeRequest')
        ->missing($withdrawn)
        ->name('requests.approve');
    Route::patch('requests/{changeRequest}/reject', [AdminScheduleChangeController::class, 'reject'])
        ->whereNumber('changeRequest')
        ->missing($withdrawn)
        ->name('requests.reject');

    Route::get('reminders', [AdminReminderController::class, 'index'])->name('reminders.index');
    Route::post('reminders', [AdminReminderController::class, 'send'])->name('reminders.send');
    Route::post('reminders/{reminder}/resend', [AdminReminderController::class, 'resend'])
        ->whereNumber('reminder')
        ->name('reminders.resend');
});

// Halaman informasi puskesmas, tanpa login.
Route::name('public.')->controller(PublicController::class)->group(function () {
    Route::get('puskesmas', 'home')->name('home');
    Route::get('profil', 'profile')->name('profile');
    Route::get('layanan', 'services')->name('services');
    Route::get('berita', 'news')->name('news');
    Route::get('kontak', 'contact')->name('contact');
});

// Portal pasien (BR-05): hanya data miliknya. Jadwal tidak bisa diubah langsung; pasien hanya
// mengirim permintaan ganti atau batal yang berlaku setelah disetujui admin.
Route::middleware(EnsurePatient::class)->name('patient.')->group(function () {
    Route::get('/', PatientDashboardController::class)->name('dashboard');
    Route::get('jadwal', [PatientScheduleController::class, 'index'])->name('schedules.index');
    Route::get('riwayat', [PatientHistoryController::class, 'index'])->name('history.index');
    Route::get('kontrol/{schedule}', [PatientScheduleController::class, 'show'])
        ->whereNumber('schedule')
        ->name('schedules.show');
    Route::post('kontrol/{schedule}/permintaan', [PatientScheduleChangeController::class, 'store'])
        ->whereNumber('schedule')
        ->name('schedules.request');
    Route::delete('kontrol/{schedule}/permintaan', [PatientScheduleChangeController::class, 'destroy'])
        ->whereNumber('schedule')
        ->name('schedules.request.withdraw');
});
