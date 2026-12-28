<?php

namespace Tests;

use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Rabu pagi, supaya "hari ini" dan "mendatang" tidak bergantung pada tanggal menjalankan test.
        Carbon::setTestNow('2026-12-16 10:00:00');

        // Nilai tetap, agar hasil test tidak ikut berubah karena isi .env masing-masing laptop.
        config([
            'pulih.admin_allowed_email_domains' => ['puskesmaspulih.go.id'],
            'pulih.local_oauth_simulator' => false,
            'pulih.faskes' => ['nama' => 'Puskesmas PULIH', 'alamat' => null, 'telepon' => null],
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
        ]);

        // Test memeriksa data dari controller, bukan tampilan. View kosong di tests/views
        // didahulukan, sehingga test tetap berlaku sebelum maupun sesudah view frontend dibuat.
        $this->withoutVite();
        view()->getFinder()->prependLocation(base_path('tests/views'));
    }

    protected function admin(array $attributes = []): Admin
    {
        return Admin::factory()->create($attributes + ['email' => fake()->unique()->userName().'@puskesmaspulih.go.id']);
    }

    /** Pasien beserta akunnya. */
    protected function patient(array $attributes = [], string $status = PatientAccount::STATUS_ACTIVE): Patient
    {
        $patient = Patient::factory()->create($attributes);
        PatientAccount::factory()->for($patient)->create(['status' => $status]);

        return $patient;
    }

    protected function schedule(Patient $patient, string $date, string $status = ControlSchedule::STATUS_SCHEDULED, array $attributes = []): ControlSchedule
    {
        return ControlSchedule::factory()->for($patient)->create($attributes + [
            'tanggal_kontrol' => $date,
            'status' => $status,
            'poli_layanan' => 'Poli Umum',
            'catatan' => null,
        ]);
    }
}
