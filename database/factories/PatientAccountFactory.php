<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PatientAccount>
 */
class PatientAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pasien' => Patient::factory(),
            'status' => PatientAccount::STATUS_ACTIVE,
            'dibuat_otomatis_pada' => now(),
            'terakhir_login_pada' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => PatientAccount::STATUS_INACTIVE]);
    }
}
