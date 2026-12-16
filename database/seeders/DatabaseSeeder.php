<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi database dengan data dummy. Jalankan lewat `php artisan migrate:fresh --seed`.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            PatientSeeder::class,
            ControlScheduleSeeder::class,
            EmailReminderSeeder::class,
        ]);
    }
}
