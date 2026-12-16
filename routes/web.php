<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\PatientAuthController;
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
