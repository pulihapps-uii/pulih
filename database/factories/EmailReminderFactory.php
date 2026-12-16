<?php

namespace Database\Factories;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailReminder>
 */
class EmailReminderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pasien' => Patient::factory(),
            'id_admin' => fn (array $attributes) => Patient::findOrFail($attributes['id_pasien'])->id_admin,
            'id_jadwal' => null,
            'subjek' => 'Pengingat Jadwal Kontrol',
            'isi_pesan' => 'Kami mengingatkan jadwal kontrol Anda. Silakan cek tanggal dan jamnya di website PULIH.',
            'email_tujuan' => fn (array $attributes) => Patient::findOrFail($attributes['id_pasien'])->email,
            'status_kirim' => EmailReminder::STATUS_QUEUED,
            'dikirim_pada' => null,
        ];
    }

    /**
     * Kaitkan reminder dengan jadwal beserta pasien dan admin pemilik jadwal tersebut.
     */
    public function forSchedule(ControlSchedule $schedule): static
    {
        return $this->state([
            'id_jadwal' => $schedule->id,
            'id_pasien' => $schedule->id_pasien,
            'id_admin' => $schedule->id_admin,
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status_kirim' => EmailReminder::STATUS_SENT,
            'dikirim_pada' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status_kirim' => EmailReminder::STATUS_FAILED,
            'dikirim_pada' => null,
        ]);
    }
}
