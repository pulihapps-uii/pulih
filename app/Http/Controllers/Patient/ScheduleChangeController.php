<?php

declare(strict_types=1);

namespace App\Http\Controllers\Patient;

use App\Http\Requests\Patient\StoreScheduleChangeRequest;
use App\Services\ScheduleChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleChangeController
{
    public function store(StoreScheduleChangeRequest $request, ScheduleChangeService $service): RedirectResponse
    {
        $schedule = $request->ownSchedule();
        $back = redirect()->route('patient.schedules.show', $schedule->id);

        if ($service->submit($schedule, $request->validated()) === null) {
            return $back->with('error', 'Permintaan tidak bisa dikirim. Jadwal sudah lewat atau tidak aktif, atau masih ada permintaan yang menunggu.');
        }

        return $back->with('success', 'Permintaan terkirim. Jadwal Anda tetap berlaku sampai disetujui petugas.');
    }

    public function destroy(Request $request, string $schedule, ScheduleChangeService $service): RedirectResponse
    {
        // Dicari hanya di antara jadwal milik pasien ini (BR-05).
        $schedule = $request->user('patient')->controlSchedules()->findOrFail($schedule);
        $back = redirect()->route('patient.schedules.show', $schedule->id);

        return $service->withdraw($schedule)
            ? $back->with('success', 'Permintaan ditarik. Jadwal Anda tidak berubah.')
            : $back->with('error', 'Tidak ada permintaan yang menunggu. Mungkin sudah diputuskan petugas.');
    }
}
