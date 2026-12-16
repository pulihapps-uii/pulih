<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RendersPage;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Models\ControlSchedule;
use App\Models\Patient;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleController
{
    use RendersPage;

    public function index(Request $request): View|JsonResponse
    {
        $status = $request->query('status');
        $status = in_array($status, [
            ControlSchedule::STATUS_SCHEDULED,
            ControlSchedule::STATUS_COMPLETED,
            ControlSchedule::STATUS_CANCELLED,
        ], true) ? $status : null;

        $schedules = ControlSchedule::query()
            ->with('patient')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('tanggal_kontrol')
            ->orderByDesc('waktu_kontrol')
            ->paginate(15)
            ->withQueryString();

        // Untuk pilihan pasien di form tambah jadwal.
        $patients = Patient::query()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'nik']);

        return $this->page('admin.schedules.index', compact('schedules', 'patients', 'status'));
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        ControlSchedule::query()->create([
            ...$request->validated(),
            'id_admin' => $request->user('admin')->id,
            'status' => ControlSchedule::STATUS_SCHEDULED,
        ]);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal kontrol tersimpan.');
    }

    /** Tandai selesai, sehingga jadwal pindah ke Riwayat Kontrol pasien. Catatan boleh diperbarui. */
    public function complete(Request $request, ControlSchedule $schedule): RedirectResponse
    {
        $data = $request->validate(
            ['catatan' => ['nullable', 'string', 'max:2000']],
            ['catatan.max' => 'Catatan terlalu panjang.'],
        );

        if ($schedule->status !== ControlSchedule::STATUS_SCHEDULED) {
            return redirect()->route('admin.schedules.index')
                ->with('error', 'Hanya jadwal yang masih terjadwal yang bisa ditandai selesai.');
        }

        $schedule->update([
            'status' => ControlSchedule::STATUS_COMPLETED,
            // Catatan kosong tidak menghapus catatan lama.
            'catatan' => $data['catatan'] ?? $schedule->catatan,
        ]);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal ditandai selesai.');
    }
}
