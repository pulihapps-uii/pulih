<?php

namespace Database\Factories;

use App\Models\ControlSchedule;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ControlSchedule>
 */
class ControlScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pasien' => Patient::factory(),
            'id_admin' => fn (array $attributes) => Patient::findOrFail($attributes['id_pasien'])->id_admin,
            'tanggal_kontrol' => today()->addWeekdays(fake()->numberBetween(1, 30)),
            'waktu_kontrol' => fake()->randomElement(['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '13:00']),
            'poli_layanan' => fake()->randomElement(['Poli Penyakit Dalam', 'Poli Jantung', 'Poli Umum', 'Kontrol PTM']),
            'catatan' => 'Harap datang 15 menit lebih awal dan membawa buku kontrol.',
            'status' => ControlSchedule::STATUS_SCHEDULED,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'tanggal_kontrol' => today()->subWeekdays(fake()->numberBetween(1, 120)),
            'catatan' => 'Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.',
            'status' => ControlSchedule::STATUS_COMPLETED,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'catatan' => 'Jadwal dibatalkan atas permintaan pasien.',
            'status' => ControlSchedule::STATUS_CANCELLED,
        ]);
    }
}
