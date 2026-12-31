<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\ScheduleChangeRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Permintaan ganti/batal jadwal dari pasien. Jadwal tidak berubah sebelum admin menyetujui.
 * Baris jadwal dikunci dulu, supaya dua klik bersamaan tidak menghasilkan dua permintaan atau dua keputusan.
 */
class ScheduleChangeService
{
    public function __construct(private readonly ReminderService $reminders) {}

    /**
     * Null bila jadwalnya tidak bisa diubah lagi, atau sudah ada permintaan yang menunggu.
     *
     * @param  array{jenis: string, alasan: string, tanggal_baru?: string, waktu_baru?: string}  $data
     */
    public function submit(ControlSchedule $schedule, array $data): ?ScheduleChangeRequest
    {
        return DB::transaction(function () use ($schedule, $data) {
            $schedule = ControlSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if (! $schedule->canBeChangedByPatient() || $schedule->changeRequests()->pending()->exists()) {
                return null;
            }

            return $schedule->changeRequests()->create([
                ...$data,
                'tanggal_lama' => $schedule->tanggal_kontrol,
                'waktu_lama' => $schedule->waktu_kontrol,
            ]);
        });
    }

    /** Pesan kenapa tidak bisa disetujui, atau null bila berhasil. */
    public function approve(ScheduleChangeRequest $change, Admin $admin): ?string
    {
        return DB::transaction(function () use ($change, $admin) {
            $schedule = ControlSchedule::query()->lockForUpdate()->findOrFail($change->id_jadwal);
            $change = ScheduleChangeRequest::query()->lockForUpdate()->find($change->id);

            if ($change === null) {
                return 'Permintaan ini sudah ditarik pasien.';
            }

            if ($change->status !== ScheduleChangeRequest::STATUS_PENDING) {
                return 'Permintaan ini sudah diputuskan.';
            }

            if ($schedule->status !== ControlSchedule::STATUS_SCHEDULED) {
                return 'Jadwalnya sudah tidak terjadwal. Tolak permintaan ini.';
            }

            if ($schedule->tanggal_kontrol->toDateString() !== $change->tanggal_lama->toDateString()
                || $schedule->waktu_kontrol !== $change->waktu_lama) {
                return 'Jadwalnya sudah diubah sejak pasien mengajukan. Tolak permintaan ini.';
            }

            if ($change->jenis === ScheduleChangeRequest::TYPE_CANCEL) {
                $schedule->update(['status' => ControlSchedule::STATUS_CANCELLED]);
            } else {
                $date = $change->tanggal_baru->toDateString();

                // Diperiksa lagi, karena keadaan bisa berubah sejak pasien mengajukan.
                if (Carbon::parse("{$date} {$change->waktu_baru}")->isPast()) {
                    return 'Tanggal dan jam yang diminta sudah lewat. Tolak permintaan ini.';
                }

                if (ControlSchedule::hasClash($schedule->id_pasien, $date, $change->waktu_baru, $schedule->id)) {
                    return 'Pasien sudah punya jadwal lain pada tanggal dan jam tersebut.';
                }

                $schedule->update(['tanggal_kontrol' => $date, 'waktu_kontrol' => $change->waktu_baru]);
            }

            $change->update([
                'status' => ScheduleChangeRequest::STATUS_APPROVED,
                'id_admin' => $admin->id,
                'diputuskan_pada' => now(),
            ]);

            return null;
        });
    }

    /** False bila permintaannya sudah diputuskan. */
    public function reject(ScheduleChangeRequest $change, Admin $admin, ?string $note): bool
    {
        return ScheduleChangeRequest::query()->whereKey($change->id)->pending()->update([
            'status' => ScheduleChangeRequest::STATUS_REJECTED,
            'catatan_admin' => $note,
            'id_admin' => $admin->id,
            'diputuskan_pada' => now(),
        ]) === 1;
    }

    /** Pasien menarik permintaannya yang belum diputuskan. False bila tidak ada yang menunggu. */
    public function withdraw(ControlSchedule $schedule): bool
    {
        return $schedule->changeRequests()->pending()->delete() > 0;
    }

    /**
     * Memberi tahu pasien lewat email, dan tercatat di riwayat reminder (BR-07).
     * Alasan pasien dan catatan petugas tidak ikut dikirim (BR-06). False bila emailnya gagal.
     */
    public function notify(ScheduleChangeRequest $change, Admin $admin): bool
    {
        $schedule = $change->schedule()->with('patient')->firstOrFail();
        $isCancel = $change->jenis === ScheduleChangeRequest::TYPE_CANCEL;
        $approved = $change->status === ScheduleChangeRequest::STATUS_APPROVED;

        $kind = $isCancel ? 'pembatalan' : 'ganti jadwal';
        $when = $schedule->tanggal_kontrol->locale('id')->translatedFormat('l, j F Y')." pukul {$schedule->waktu_kontrol} WIB";
        $message = match (true) {
            $approved && $isCancel => "Permintaan pembatalan Anda disetujui. Jadwal kontrol {$when} sudah dibatalkan.",
            $approved => "Permintaan ganti jadwal Anda disetujui. Jadwal kontrol Anda sekarang {$when}.",
            default => "Permintaan {$kind} Anda belum bisa disetujui. Jadwal kontrol Anda tetap {$when}. Keterangannya ada di web PULIH.",
        };

        $reminder = $this->reminders->send(
            $admin,
            $schedule->patient,
            // Jadwal yang sudah batal tidak dilampirkan, agar email tidak menampilkannya sebagai jadwal aktif.
            $schedule->status === ControlSchedule::STATUS_SCHEDULED ? $schedule : null,
            "Permintaan {$kind} ".($approved ? 'disetujui' : 'ditolak'),
            $message,
        );

        return $reminder->status_kirim === EmailReminder::STATUS_SENT;
    }

    /** Dipakai saat admin membatalkan atau menyelesaikan jadwal, supaya tidak ada yang menunggu selamanya. */
    public function closePending(ControlSchedule $schedule, Admin $admin, string $note): void
    {
        $schedule->changeRequests()->pending()->get()
            ->each(fn (ScheduleChangeRequest $change) => $this->reject($change, $admin, $note));
    }
}
