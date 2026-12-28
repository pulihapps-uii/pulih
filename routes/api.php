<?php

use App\Http\Controllers\Api\JadwalController;
use Illuminate\Support\Facades\Route;

// Tugas kuliah: API ini hanya aktif di komputer lokal (APP_ENV=local).
if (app()->isLocal()) {
    Route::get('/jadwal', [JadwalController::class, 'index']);
    Route::post('/jadwal', [JadwalController::class, 'store']);
}
