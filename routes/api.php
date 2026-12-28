<?php

declare(strict_types=1);

use App\Http\Controllers\Api\JadwalController;
use Illuminate\Support\Facades\Route;

// Tugas kuliah: API ini hanya aktif di komputer lokal dan saat test, tidak di production.
if (app()->environment('local', 'testing')) {
    // Maksimal 60 permintaan per menit per IP.
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/jadwal', [JadwalController::class, 'index']);
        Route::post('/jadwal', [JadwalController::class, 'store']);
        Route::put('/jadwal', [JadwalController::class, 'update']);
        Route::delete('/jadwal', [JadwalController::class, 'destroy']);
    });
}
