<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\HealthcareEmailPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** BR-01 / FR-01: Admin masuk dengan Google, khusus email resmi layanan kesehatan. */
class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private function loginWithGoogle(string $email, bool $verified = true, string $googleId = 'google-1')
    {
        $user = (new GoogleUser)
            ->setRaw(['email_verified' => $verified])
            ->map(['id' => $googleId, 'name' => 'Petugas', 'email' => $email, 'avatar' => null]);

        Socialite::shouldReceive('driver->user')->andReturn($user);

        return $this->get(route('admin.google.callback', ['code' => 'x', 'state' => 'y']));
    }

    public function test_email_faskes_diizinkan_dan_admin_tercatat(): void
    {
        $this->loginWithGoogle('baru@puskesmaspulih.go.id')->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
        $this->assertDatabaseHas('admins', ['google_id' => 'google-1', 'email' => 'baru@puskesmaspulih.go.id']);
    }

    public function test_admin_dari_seeder_dikenali_lewat_email(): void
    {
        $admin = $this->admin(['email' => 'ratna@puskesmaspulih.go.id', 'google_id' => 'dummy']);

        $this->loginWithGoogle('ratna@puskesmaspulih.go.id', googleId: 'asli');

        $this->assertSame('asli', $admin->fresh()->google_id);
        $this->assertSame(1, Admin::count());
    }

    public static function emailTerlarang(): array
    {
        return [
            'gmail' => ['petugas@gmail.com'],
            'yahoo' => ['petugas@yahoo.com'],
            'yahoo Indonesia' => ['petugas@yahoo.co.id'],
            'domain mirip' => ['petugas@puskesmaspulih.go.id.penipu.com'],
            'awalan tambahan' => ['petugas@palsupuskesmaspulih.go.id'],
        ];
    }

    #[DataProvider('emailTerlarang')]
    public function test_email_selain_faskes_ditolak(string $email): void
    {
        $this->loginWithGoogle($email)
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
        $this->assertSame(0, Admin::count());
    }

    public function test_email_umum_tetap_ditolak_walau_masuk_daftar_env(): void
    {
        config(['pulih.admin_allowed_email_domains' => ['pulih.my.id']]);

        $this->assertFalse((new HealthcareEmailPolicy)->allows('petugas@gmail.com'));
    }

    public function test_alamat_pengecualian_boleh_masuk(): void
    {
        config(['pulih.admin_allowed_emails' => ['pulihapps@gmail.com']]);

        $this->loginWithGoogle('PulihApps@Gmail.com')->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
    }

    public function test_gmail_lain_tetap_ditolak_walau_ada_pengecualian(): void
    {
        config(['pulih.admin_allowed_emails' => ['pulihapps@gmail.com']]);

        $this->loginWithGoogle('orang.lain@gmail.com')->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_pengecualian_tidak_berlaku_untuk_email_belum_terverifikasi(): void
    {
        config(['pulih.admin_allowed_emails' => ['pulihapps@gmail.com']]);

        $this->loginWithGoogle('pulihapps@gmail.com', verified: false)->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_tanpa_daftar_domain_semua_ditolak(): void
    {
        config(['pulih.admin_allowed_email_domains' => []]);

        $this->assertFalse((new HealthcareEmailPolicy)->allows('petugas@puskesmaspulih.go.id'));
    }

    public function test_email_belum_terverifikasi_ditolak(): void
    {
        $this->loginWithGoogle('petugas@puskesmaspulih.go.id', verified: false)->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_simulator_tetap_menerapkan_aturan_domain(): void
    {
        config(['pulih.local_oauth_simulator' => true]);

        $this->get(route('admin.google.redirect', ['email' => 'x@gmail.com']))->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        $this->get(route('admin.google.redirect', ['email' => 'x@puskesmaspulih.go.id']))->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');
    }

    public function test_simulator_mati_di_luar_localhost(): void
    {
        config(['pulih.local_oauth_simulator' => true]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.9'])
            ->get(route('admin.google.redirect', ['email' => 'x@puskesmaspulih.go.id']));

        $this->assertGuest('admin');
    }

    public function test_simulator_mati_di_server_produksi(): void
    {
        config(['pulih.local_oauth_simulator' => true]);
        $this->app['env'] = 'production';

        $this->get(route('admin.google.redirect', ['email' => 'x@puskesmaspulih.go.id']));

        $this->assertGuest('admin');
    }

    public function test_halaman_admin_tertutup_untuk_tamu_dan_pasien(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->actingAs($this->patient(), 'patient')
            ->get(route('admin.patients.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_akses_dicabut_bila_domain_tidak_lagi_diizinkan(): void
    {
        $this->actingAs($this->admin(), 'admin');
        config(['pulih.admin_allowed_email_domains' => ['faskes-lain.go.id']]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_admin_bisa_keluar(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }
}
