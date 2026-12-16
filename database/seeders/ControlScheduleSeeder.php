<?php

namespace Database\Seeders;

use App\Models\ControlSchedule;
use App\Models\Patient;
use Illuminate\Database\Seeder;

class ControlScheduleSeeder extends Seeder
{
    /**
     * Tanggal dihitung relatif terhadap hari ini (dalam hari kerja), sehingga jadwal
     * `scheduled` selalu mendatang dan riwayat `completed` selalu lampau.
     */
    public function run(): void
    {
        $scheduled = ControlSchedule::STATUS_SCHEDULED;
        $completed = ControlSchedule::STATUS_COMPLETED;
        $cancelled = ControlSchedule::STATUS_CANCELLED;

        $bawaBukuKontrol = 'Harap datang 15 menit lebih awal dan membawa buku kontrol.';
        $bawaObat = 'Mohon membawa sisa obat dan buku kontrol.';
        $selesai = 'Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.';

        // Email pasien => [selisih hari kerja, jam, poli/layanan, status, catatan]
        $schedules = [
            'siti.aminah@example.com' => [
                [2, '08:30', 'Poli Penyakit Dalam', $scheduled, $bawaBukuKontrol],
                [22, '08:30', 'Kontrol PTM', $scheduled, $bawaObat],
                [-20, '09:00', 'Poli Penyakit Dalam', $completed, $selesai],
                [-42, '08:30', 'Kontrol PTM', $completed, $selesai],
                [-64, '10:00', 'Cek Tensi', $completed, 'Kontrol selesai. Pasien hadir tepat waktu.'],
            ],
            'bambang.sutrisno@example.com' => [
                [3, '09:00', 'Poli Penyakit Dalam', $scheduled, $bawaObat],
                [-19, '09:30', 'Poli Penyakit Dalam', $completed, $selesai],
                [-41, '09:00', 'Kontrol PTM', $completed, $selesai],
            ],
            'sri.wahyuni@example.com' => [
                [5, '10:00', 'Cek Tensi', $scheduled, $bawaBukuKontrol],
                [-17, '10:00', 'Poli Penyakit Dalam', $completed, $selesai],
            ],
            'slamet.riyadi@example.com' => [
                [1, '08:00', 'Poli Jantung', $scheduled, 'Harap datang bersama pendamping. Kursi roda tersedia di lobi.'],
                [-21, '08:00', 'Poli Jantung', $completed, $selesai],
                [-43, '08:30', 'Poli Jantung', $completed, $selesai],
            ],
            'endang.lestari@example.com' => [
                [8, '13:00', 'Kontrol PTM', $scheduled, $bawaBukuKontrol],
                [4, '13:00', 'Kontrol PTM', $cancelled, 'Dibatalkan atas permintaan pasien dan dijadwalkan ulang.'],
                [-25, '13:30', 'Kontrol PTM', $completed, $selesai],
            ],
            'joko.widianto@example.com' => [
                [10, '09:30', 'Poli Umum', $scheduled, null],
            ],
            'nur.hidayati@example.com' => [
                [6, '10:30', 'Poli Penyakit Dalam', $scheduled, $bawaObat],
                [-16, '10:30', 'Poli Penyakit Dalam', $completed, $selesai],
            ],
            'suparman@example.com' => [
                [-90, '08:00', 'Kontrol PTM', $completed, 'Kontrol terakhir sebelum pasien pindah domisili.'],
            ],
        ];

        foreach ($schedules as $email => $rows) {
            $patient = Patient::query()->where('email', $email)->firstOrFail();

            foreach ($rows as [$hariKerja, $jam, $poli, $status, $catatan]) {
                ControlSchedule::factory()->for($patient)->create([
                    'tanggal_kontrol' => today()->addWeekdays($hariKerja),
                    'waktu_kontrol' => $jam,
                    'poli_layanan' => $poli,
                    'catatan' => $catatan,
                    'status' => $status,
                ]);
            }
        }
    }
}
