<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** BR-03 / FR-07: pasien masuk hanya dengan Nama Lengkap dan Tanggal Lahir. */
class PatientLoginTest extends TestCase
{
    use RefreshDatabase;

    private function siti(string $status = PatientAccount::STATUS_ACTIVE): Patient
    {
        return $this->patient(['nama_lengkap' => 'Siti Aminah', 'tanggal_lahir' => '1958-03-12'], $status);
    }

    private function login(string $name = 'Siti Aminah', string $birthDate = '1958-03-12')
    {
        return $this->post(route('patient.login.submit'), ['nama_lengkap' => $name, 'tanggal_lahir' => $birthDate]);
    }

    public function test_berhasil_tanpa_memandang_huruf_besar_dan_spasi(): void
    {
        $patient = $this->siti();

        $this->login('  sITI    aminah ')->assertRedirect(route('patient.dashboard'));

        $this->assertAuthenticatedAs($patient, 'patient');
        $this->assertGuest('admin');
        $this->assertNotNull($patient->account->fresh()->terakhir_login_pada);
    }

    public static function dataSalah(): array
    {
        return [
            'tanggal lahir salah' => ['Siti Aminah', '1958-03-13'],
            'nama tidak lengkap' => ['Siti', '1958-03-12'],
            'karakter wildcard' => ['%', '1958-03-12'],
        ];
    }

    #[DataProvider('dataSalah')]
    public function test_data_salah_ditolak(string $name, string $birthDate): void
    {
        $this->siti();

        $this->login($name, $birthDate)->assertSessionHasErrors('nama_lengkap');

        $this->assertGuest('patient');
    }

    public function test_akun_tidak_aktif_ditolak(): void
    {
        $this->siti(PatientAccount::STATUS_INACTIVE);

        $this->login()->assertSessionHasErrors('nama_lengkap');

        $this->assertGuest('patient');
    }

    public function test_data_kembar_ditolak_agar_tidak_salah_masuk(): void
    {
        $this->siti();
        $this->siti();

        $this->login()->assertSessionHasErrors('nama_lengkap');

        $this->assertGuest('patient');
    }

    public function test_kedua_isian_wajib(): void
    {
        $this->login('', '')->assertSessionHasErrors(['nama_lengkap', 'tanggal_lahir']);
    }

    public function test_percobaan_berulang_dibatasi(): void
    {
        $this->siti();

        foreach (range(1, 5) as $day) {
            $this->login(birthDate: "1958-04-0{$day}");
        }

        // Data yang benar pun ditahan sementara.
        $this->login()->assertSessionHasErrors('nama_lengkap');
        $this->assertGuest('patient');
    }

    public function test_berganti_ip_tidak_melewati_batas_per_nama(): void
    {
        $this->siti();

        // 20 percobaan gagal, masing-masing dari IP berbeda.
        foreach (range(1, 20) as $n) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$n}"])->login(birthDate: '1958-04-01')
                ->assertInvalid(['nama_lengkap' => 'Nama atau tanggal lahir tidak cocok']);
        }

        // IP yang belum pernah mencoba pun ditahan, walau datanya benar.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->login()
            ->assertInvalid(['nama_lengkap' => 'Terlalu banyak percobaan']);
        $this->assertGuest('patient');

        $this->travel(61)->seconds();
        $this->login()->assertRedirect(route('patient.dashboard'));
    }

    public function test_batas_harian_per_nama(): void
    {
        $this->siti();

        // 50 percobaan gagal dengan IP berbeda, diberi jeda agar batas per menit tidak ikut kena.
        foreach (range(1, 50) as $n) {
            $this->travel(4)->seconds();
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$n}"])->login(birthDate: '1958-04-01')
                ->assertInvalid(['nama_lengkap' => 'Nama atau tanggal lahir tidak cocok']);
        }

        $this->travel(1)->hours();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->login()
            ->assertInvalid(['nama_lengkap' => 'coba lagi dalam 23 jam']);
        $this->assertGuest('patient');

        $this->travel(24)->hours();
        $this->login()->assertRedirect(route('patient.dashboard'));
    }

    public function test_akun_yang_dinonaktifkan_langsung_dikeluarkan(): void
    {
        $patient = $this->siti();
        $this->login();

        $patient->account->update(['status' => PatientAccount::STATUS_INACTIVE]);

        $this->get(route('patient.dashboard'))->assertRedirect(route('patient.login'));
        $this->assertGuest('patient');
    }

    public function test_pasien_bisa_keluar(): void
    {
        $this->actingAs($this->siti(), 'patient')
            ->post(route('patient.logout'))
            ->assertRedirect(route('patient.login'));

        $this->assertGuest('patient');
    }
}
