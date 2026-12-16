<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/** BR-02 / FR-02 / FR-03: registrasi oleh Admin sekaligus membuat akun pasien. */
class PatientRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'nik' => '3404990101600001',
            'nama_lengkap' => '  Budi   Santoso ',
            'tanggal_lahir' => '1960-01-01',
            'email' => ' Budi@Example.com ',
            'no_hp' => '0812-0000 1234',
            'alamat' => 'Sleman',
            'catatan_admin' => null,
        ];
    }

    public function test_registrasi_membuat_pasien_dan_akun_aktif(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.patients.store'), $this->form())
            ->assertRedirect(route('admin.patients.index'))
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');

        $patient = Patient::sole();
        $this->assertSame('Budi Santoso', $patient->nama_lengkap);
        $this->assertSame('budi@example.com', $patient->email);
        $this->assertSame('081200001234', $patient->no_hp);
        $this->assertSame($admin->id, $patient->id_admin);
        $this->assertSame(PatientAccount::STATUS_ACTIVE, $patient->account->status);
        $this->assertNotNull($patient->account->dibuat_otomatis_pada);
    }

    public function test_nik_dan_email_tidak_boleh_ganda(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->post(route('admin.patients.store'), $this->form());

        $this->post(route('admin.patients.store'), $this->form(['email' => 'lain@example.com']))
            ->assertSessionHasErrors('nik');
        $this->post(route('admin.patients.store'), $this->form(['nik' => '3404990101600002', 'email' => 'BUDI@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Patient::count());
    }

    public function test_data_wajib_dan_format_divalidasi(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.patients.store'), [])
            ->assertSessionHasErrors(['nik', 'nama_lengkap', 'tanggal_lahir', 'email', 'no_hp', 'alamat']);
        $this->post(route('admin.patients.store'), $this->form(['nik' => '123', 'email' => 'bukan-email', 'no_hp' => 'abc', 'tanggal_lahir' => '2030-01-01']))
            ->assertSessionHasErrors(['nik', 'email', 'no_hp', 'tanggal_lahir']);

        $this->assertSame(0, Patient::count());
    }

    public function test_pasien_tidak_tersimpan_bila_akun_gagal_dibuat(): void
    {
        PatientAccount::creating(fn () => throw new RuntimeException('gagal'));

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.patients.store'), $this->form())
            ->assertServerError();

        $this->assertSame(0, Patient::count());
    }

    public function test_petugas_diperingatkan_bila_nama_dan_tanggal_lahir_kembar(): void
    {
        $this->patient(['nama_lengkap' => 'budi santoso', 'tanggal_lahir' => '1960-01-01']);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.patients.store'), $this->form())
            ->assertSessionHas('warning');
    }

    public function test_pasien_tidak_bisa_mendaftarkan_diri(): void
    {
        $this->post(route('admin.patients.store'), $this->form())->assertRedirect(route('admin.login'));

        $this->assertSame(0, Patient::count());
    }
}
