<?php

namespace Tests\Feature;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\PatientAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManageTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $changes = []): array
    {
        return $changes + [
            'nik' => '3404000000000001',
            'nama_lengkap' => 'Siti Aminah',
            'tanggal_lahir' => '1960-08-17',
            'email' => 'siti@example.com',
            'no_hp' => '081200000001',
            'alamat' => 'Jalan Contoh 1',
        ];
    }

    public function test_ubah_data_pasien_boleh_memakai_nik_dan_email_sendiri(): void
    {
        $patient = $this->patient(['nik' => '3404000000000001', 'email' => 'siti@example.com']);

        $this->actingAs($this->admin(), 'admin')
            ->put("/admin/patients/{$patient->id}", $this->data(['nama_lengkap' => 'Siti Aminah Baru']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('Siti Aminah Baru', $patient->fresh()->nama_lengkap);
    }

    public function test_ubah_data_pasien_tidak_boleh_memakai_nik_pasien_lain(): void
    {
        $this->patient(['nik' => '3404000000000001']);
        $patient = $this->patient(['nik' => '3404000000000002']);

        $this->actingAs($this->admin(), 'admin')
            ->put("/admin/patients/{$patient->id}", $this->data())
            ->assertSessionHasErrors('nik');
    }

    public function test_nonaktifkan_lalu_aktifkan_akun(): void
    {
        $patient = $this->patient();
        $this->actingAs($this->admin(), 'admin');

        $this->patch("/admin/patients/{$patient->id}/account", ['status' => 'inactive'])->assertSessionHas('success');
        $this->assertSame(PatientAccount::STATUS_INACTIVE, $patient->account()->value('status'));

        $this->patch("/admin/patients/{$patient->id}/account", ['status' => 'active']);
        $this->assertSame(PatientAccount::STATUS_ACTIVE, $patient->account()->value('status'));

        $this->patch("/admin/patients/{$patient->id}/account", ['status' => 'hapus'])->assertSessionHasErrors('status');
    }

    public function test_hapus_pasien_beserta_akunnya(): void
    {
        $patient = $this->patient();

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.patients.destroy', $patient))
            ->assertRedirect(route('admin.patients.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($patient);
        $this->assertDatabaseMissing('patient_accounts', ['id_pasien' => $patient->id]);
    }

    public function test_pasien_yang_punya_jadwal_tidak_bisa_dihapus(): void
    {
        $patient = $this->patient();
        $this->schedule($patient, '2026-12-20', ControlSchedule::STATUS_CANCELLED);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.patients.destroy', $patient))
            ->assertRedirect(route('admin.patients.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($patient);
        $this->assertDatabaseHas('patient_accounts', ['id_pasien' => $patient->id]);
    }

    public function test_pasien_yang_hanya_punya_reminder_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $patient = $this->patient();
        EmailReminder::query()->create([
            'id_admin' => $admin->id,
            'id_pasien' => $patient->id,
            'subjek' => 'Pengingat',
            'isi_pesan' => 'Halo',
            'email_tujuan' => $patient->email,
            'status_kirim' => EmailReminder::STATUS_SENT,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.patients.destroy', $patient))
            ->assertSessionHas('error');

        $this->assertModelExists($patient);
    }

    public function test_tamu_dan_pasien_tidak_bisa_menghapus_pasien(): void
    {
        $patient = $this->patient();

        $this->delete(route('admin.patients.destroy', $patient))->assertRedirect(route('admin.login'));
        $this->actingAs($patient, 'patient')
            ->delete(route('admin.patients.destroy', $patient))
            ->assertRedirect(route('admin.login'));

        $this->assertModelExists($patient);
    }

    public function test_ubah_dan_batalkan_jadwal(): void
    {
        $schedule = $this->schedule($this->patient(), '2026-12-20', attributes: ['catatan' => 'Lama']);
        $this->actingAs($this->admin(), 'admin');

        $this->put("/admin/schedules/{$schedule->id}", [
            'tanggal_kontrol' => '2026-12-22', 'waktu_kontrol' => '10:30', 'poli_layanan' => 'Cek Tensi', 'catatan' => '',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $schedule->refresh();
        $this->assertSame('2026-12-22', $schedule->tanggal_kontrol->toDateString());
        $this->assertSame('10:30', $schedule->waktu_kontrol);
        $this->assertNull($schedule->catatan);

        $this->patch("/admin/schedules/{$schedule->id}/cancel")->assertSessionHas('success');
        $this->assertSame(ControlSchedule::STATUS_CANCELLED, $schedule->fresh()->status);

        // Yang sudah batal tidak bisa diubah atau dibatalkan lagi.
        $this->patch("/admin/schedules/{$schedule->id}/cancel")->assertSessionHas('error');
    }

    public function test_pasien_tidak_bisa_memakai_aksi_admin(): void
    {
        $patient = $this->patient();
        $schedule = $this->schedule($patient, '2026-12-20');

        $this->actingAs($patient, 'patient')
            ->patch("/admin/schedules/{$schedule->id}/cancel")
            ->assertRedirect('/admin/login');

        $this->assertSame(ControlSchedule::STATUS_SCHEDULED, $schedule->fresh()->status);
    }
}
