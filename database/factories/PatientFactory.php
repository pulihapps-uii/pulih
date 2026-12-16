<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggalLahir = fake()->dateTimeBetween('-80 years', '-35 years');

        return [
            'id_admin' => Admin::factory(),
            // Kode wilayah 340499 tidak terdaftar, sehingga NIK dummy tidak menyamai NIK warga.
            'nik' => '340499'.$tanggalLahir->format('dmy').fake()->unique()->numerify('####'),
            'nama_lengkap' => fake('id_ID')->firstName().' '.fake('id_ID')->lastName(),
            'tanggal_lahir' => $tanggalLahir->format('Y-m-d'),
            'email' => fake()->unique()->userName().'@example.com',
            'no_hp' => fake()->numerify('08120000####'),
            'alamat' => fake('id_ID')->address(),
            'catatan_admin' => null,
        ];
    }
}
