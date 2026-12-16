<?php

namespace Database\Seeders;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use Illuminate\Database\Seeder;

class EmailReminderSeeder extends Seeder
{
    public function run(): void
    {
        // Riwayat: setiap kontrol yang sudah selesai pernah diingatkan 2 hari sebelumnya.
        ControlSchedule::query()
            ->where('status', ControlSchedule::STATUS_COMPLETED)
            ->get()
            ->each(fn (ControlSchedule $schedule) => $this->createReminder($schedule, EmailReminder::STATUS_SENT));

        // Jadwal mendatang: contoh untuk setiap status pengiriman.
        $upcoming = [
            'slamet.riyadi@example.com' => EmailReminder::STATUS_SENT,
            'siti.aminah@example.com' => EmailReminder::STATUS_SENT,
            'bambang.sutrisno@example.com' => EmailReminder::STATUS_FAILED,
            'sri.wahyuni@example.com' => EmailReminder::STATUS_QUEUED,
        ];

        foreach ($upcoming as $email => $status) {
            $schedule = ControlSchedule::query()
                ->where('status', ControlSchedule::STATUS_SCHEDULED)
                ->whereRelation('patient', 'email', $email)
                ->orderBy('tanggal_kontrol')
                ->firstOrFail();

            $this->createReminder($schedule, $status);
        }
    }

    private function createReminder(ControlSchedule $schedule, string $status): void
    {
        $dibuatPada = $schedule->status === ControlSchedule::STATUS_COMPLETED
            ? $schedule->tanggal_kontrol->copy()->subDays(2)->setTime(9, 0)
            : now()->subHour();

        $tanggal = $schedule->tanggal_kontrol->locale('id')->translatedFormat('l, j F Y');

        // Nama poli dan diagnosis sengaja tidak dicantumkan (BR-06).
        EmailReminder::factory()->forSchedule($schedule)->create([
            'subjek' => "Pengingat Jadwal Kontrol - {$tanggal}",
            'isi_pesan' => "Yth. Bapak/Ibu {$schedule->patient->nama_lengkap},\n\n"
                ."Kami mengingatkan jadwal kontrol Anda pada {$tanggal} pukul {$schedule->waktu_kontrol} WIB di Puskesmas PULIH. "
                ."Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\n"
                .'Terima kasih dan semoga sehat selalu.',
            'status_kirim' => $status,
            'dikirim_pada' => $status === EmailReminder::STATUS_SENT ? $dibuatPada->copy()->addMinute() : null,
            'created_at' => $dibuatPada,
        ]);
    }
}
