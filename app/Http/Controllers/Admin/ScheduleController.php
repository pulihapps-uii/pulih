<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ReadsSearchTerm;
use App\Http\Controllers\Concerns\RendersPage;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use App\Models\ScheduleChangeRequest;
use App\Services\ReminderService;
use App\Services\ScheduleChangeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleController
{
    use ReadsSearchTerm, RendersPage;

    public function index(Request $request): View|JsonResponse
    {
        $status = $request->query('status');
        $status = in_array($status, [
            ControlSchedule::STATUS_SCHEDULED,
            ControlSchedule::STATUS_COMPLETED,
            ControlSchedule::STATUS_CANCELLED,
        ], true) ? $status : null;

        $search = $this->searchTerm($request);

        $schedules = $this->matchingSchedules($search)
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->paginate(15)
            ->withQueryString();

        // Untuk pilihan pasien di form tambah jadwal.
        $patients = Patient::query()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'nik']);

        // Permintaan pasien yang menunggu keputusan, yang paling lama dulu.
        $changeRequests = ScheduleChangeRequest::query()->pending()->with('schedule.patient')->oldest()->oldest('id')->get();

        return $this->page('admin.schedules.index', compact('schedules', 'patients', 'status', 'search', 'changeRequests'));
    }

    /** Data ringkas untuk `?search=`. Kolom ditulis satu per satu agar data pasien lain tidak ikut terkirim. */
    public function data(Request $request): JsonResponse
    {
        $schedules = $this->matchingSchedules($this->searchTerm($request))->limit(10)->get();

        return response()->json(['data' => $schedules->map(fn (ControlSchedule $schedule) => [
            'id' => $schedule->id,
            'nama_pasien' => $schedule->patient->nama_lengkap,
            'tanggal_kontrol' => $schedule->tanggal_kontrol->toDateString(),
            'waktu_kontrol' => $schedule->waktu_kontrol,
            'poli_layanan' => $schedule->poli_layanan,
            'status' => $schedule->status,
        ])]);
    }

    /**
     * Jadwal terbaru dulu, dicari pada poli/layanan dan nama pasien. Kata kosong berarti tanpa filter.
     *
     * @return Builder<ControlSchedule>
     */
    private function matchingSchedules(string $search): Builder
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return ControlSchedule::query()
            ->with('patient')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereRaw("poli_layanan like ? escape '!'", [$like])
                ->orWhereHas('patient', fn (Builder $patient) => $patient->whereRaw("nama_lengkap like ? escape '!'", [$like]))))
            ->orderByDesc('tanggal_kontrol')
            ->orderByDesc('waktu_kontrol');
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

    public function update(UpdateScheduleRequest $request, ControlSchedule $schedule, ScheduleChangeService $changes): RedirectResponse
    {
        if ($schedule->status !== ControlSchedule::STATUS_SCHEDULED) {
            return $this->rejected('diubah');
        }

        $data = $request->validated();
        // Di form ubah, catatan yang dikosongkan memang berarti dihapus.
        $data['catatan'] ??= null;
        $moved = $data['tanggal_kontrol'] !== $schedule->tanggal_kontrol->toDateString()
            || $data['waktu_kontrol'] !== $schedule->waktu_kontrol;
        $schedule->update($data);

        $message = 'Jadwal diperbarui.';
        // Permintaan pasien dibuat untuk jadwal lama, jadi ditutup agar tidak menimpa jadwal baru.
        if ($moved && $schedule->changeRequests()->pending()->exists()) {
            $changes->closePending($schedule, $request->user('admin'), 'Jadwal sudah diubah petugas.');
            $message .= ' Permintaan pasien untuk jadwal lama ditutup.';
        }

        return redirect()->route('admin.schedules.index')
            ->with('success', "{$message} Kirim reminder baru bila tanggal atau jamnya berubah.");
    }

    public function cancel(Request $request, ControlSchedule $schedule, ScheduleChangeService $changes, ReminderService $reminders): RedirectResponse
    {
        // Update bersyarat: dari dua klik bersamaan, hanya satu yang mengubah baris dan mengirim email.
        $cancelled = ControlSchedule::query()
            ->whereKey($schedule->id)
            ->where('status', ControlSchedule::STATUS_SCHEDULED)
            ->update(['status' => ControlSchedule::STATUS_CANCELLED]);

        if ($cancelled === 0) {
            return $this->rejected('dibatalkan');
        }

        $admin = $request->user('admin');
        $changes->closePending($schedule, $admin, 'Jadwal sudah dibatalkan oleh petugas.');

        // Tanpa poli dan catatan (BR-06). Jadwalnya tidak dilampirkan agar tidak tampil sebagai jadwal aktif.
        $when = $schedule->tanggal_kontrol->locale('id')->translatedFormat('l, j F Y')." pukul {$schedule->waktu_kontrol} WIB";
        $email = $reminders->send(
            $admin,
            $schedule->patient,
            null,
            'Jadwal kontrol dibatalkan',
            "Jadwal kontrol Anda pada {$when} dibatalkan oleh petugas. Silakan hubungi petugas administrasi untuk jadwal pengganti.",
        );

        $back = redirect()->route('admin.schedules.index');

        return $email->status_kirim === EmailReminder::STATUS_SENT
            ? $back->with('success', 'Jadwal dibatalkan.')
            : $back->with('warning', 'Jadwal dibatalkan, tetapi email ke pasien gagal. Kirim ulang dari Reminder Email.');
    }

    private function rejected(string $action): RedirectResponse
    {
        return redirect()->route('admin.schedules.index')
            ->with('error', "Hanya jadwal yang masih terjadwal yang bisa {$action}.");
    }

    /** Tandai selesai, sehingga jadwal pindah ke Riwayat Kontrol pasien. Catatan boleh diperbarui. */
    public function complete(Request $request, ControlSchedule $schedule, ScheduleChangeService $changes): RedirectResponse
    {
        $data = $request->validate(
            ['catatan' => ['nullable', 'string', 'max:2000']],
            ['catatan.max' => 'Catatan terlalu panjang.'],
        );

        if ($schedule->status !== ControlSchedule::STATUS_SCHEDULED) {
            return redirect()->route('admin.schedules.index')
                ->with('error', 'Hanya jadwal yang masih terjadwal yang bisa ditandai selesai.');
        }

        if ($schedule->tanggal_kontrol->gt(today())) {
            return redirect()->route('admin.schedules.index')
                ->with('error', 'Jadwal yang tanggalnya belum tiba tidak bisa ditandai selesai.');
        }

        $schedule->update([
            'status' => ControlSchedule::STATUS_COMPLETED,
            // Catatan kosong tidak menghapus catatan lama.
            'catatan' => $data['catatan'] ?? $schedule->catatan,
        ]);
        $changes->closePending($schedule, $request->user('admin'), 'Jadwal sudah selesai.');

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal ditandai selesai.');
    }
}
