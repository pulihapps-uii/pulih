<?php

namespace Tests\Feature;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API jadwal kontrol: GET, POST, PUT, dan DELETE /api/jadwal. */
class ApiJadwalTest extends TestCase
{
    use RefreshDatabase;

    private Patient $subject;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.api.token_admin' => 'token-admin', 'services.api.token_baca' => 'token-baca']);

        $this->subject = $this->patient();
    }

    private function body(array $overrides = []): array
    {
        return $overrides + [
            'id_pasien' => $this->subject->id,
            'tanggal_kontrol' => '2026-12-18',
            'waktu_kontrol' => '08:30',
            'poli_layanan' => 'Poli Umum',
        ];
    }

    public function test_200_daftar_dibagi_15_per_halaman(): void
    {
        foreach (range(1, 16) as $day) {
            $this->schedule($this->subject, today()->addDays($day)->toDateString());
        }

        $this->withToken('token-baca')->getJson('/api/jadwal')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('total', 16);

        $this->withToken('token-baca')->getJson('/api/jadwal?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_200_satu_jadwal(): void
    {
        $schedule = $this->schedule($this->subject, '2026-12-18');

        $this->withToken('token-baca')->getJson("/api/jadwal?id={$schedule->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $schedule->id);
    }

    public function test_201_id_admin_dan_status_tidak_diambil_dari_body(): void
    {
        $adminLain = $this->admin();

        $this->withToken('token-admin')->postJson('/api/jadwal', $this->body([
            'id_admin' => $adminLain->id,
            'status' => ControlSchedule::STATUS_COMPLETED,
        ]))->assertCreated();

        $schedule = ControlSchedule::sole();
        $this->assertSame($this->subject->id_admin, $schedule->id_admin);
        $this->assertSame(ControlSchedule::STATUS_SCHEDULED, $schedule->status);
    }

    public function test_400_json_rusak_dan_id_bukan_angka(): void
    {
        $this->call('POST', '/api/jadwal', server: [
            'HTTP_AUTHORIZATION' => 'Bearer token-admin',
            'CONTENT_TYPE' => 'application/json',
        ], content: '{rusak')->assertBadRequest();

        $this->withToken('token-baca')->getJson('/api/jadwal?id=abc')->assertBadRequest();
    }

    public function test_401_tanpa_token_atau_token_salah(): void
    {
        $this->getJson('/api/jadwal')->assertUnauthorized();
        // Token diperiksa sebelum isi body.
        $this->postJson('/api/jadwal', [])->assertUnauthorized();
        $this->withToken('salah')->postJson('/api/jadwal', $this->body())->assertUnauthorized();

        $this->assertSame(0, ControlSchedule::count());
    }

    public function test_403_token_baca_tidak_boleh_menambah(): void
    {
        $this->withToken('token-baca')->postJson('/api/jadwal', $this->body())->assertForbidden();

        $this->assertSame(0, ControlSchedule::count());
    }

    public function test_404_jadwal_tidak_ada(): void
    {
        $this->withToken('token-baca')->getJson('/api/jadwal?id=999')->assertNotFound();
    }

    public function test_422_data_tidak_lengkap(): void
    {
        $this->withToken('token-admin')->postJson('/api/jadwal', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_pasien', 'tanggal_kontrol', 'waktu_kontrol', 'poli_layanan']);
    }

    public function test_422_waktu_lewat_dan_jadwal_bentrok(): void
    {
        $this->schedule($this->subject, '2026-12-18', attributes: ['waktu_kontrol' => '08:30']);
        $this->withToken('token-admin');

        $this->postJson('/api/jadwal', $this->body(['tanggal_kontrol' => '2026-12-15']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_kontrol');

        // Sekarang 2026-12-16 10:00.
        $this->postJson('/api/jadwal', $this->body(['tanggal_kontrol' => '2026-12-16', 'waktu_kontrol' => '09:59']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_kontrol');

        $this->postJson('/api/jadwal', $this->body())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_kontrol');

        $this->assertSame(1, ControlSchedule::count());
    }

    public function test_put_mengubah_jadwal_tanpa_bentrok_dengan_dirinya_sendiri(): void
    {
        $schedule = $this->schedule($this->subject, '2026-12-18', attributes: ['waktu_kontrol' => '08:30', 'catatan' => 'Lama']);

        $this->withToken('token-admin')->putJson("/api/jadwal?id={$schedule->id}", $this->body([
            'id_pasien' => $this->patient()->id,
            'poli_layanan' => 'Poli Jantung',
            'status' => ControlSchedule::STATUS_COMPLETED,
        ]))->assertOk()->assertJsonPath('data.poli_layanan', 'Poli Jantung');

        $schedule->refresh();
        $this->assertSame('Poli Jantung', $schedule->poli_layanan);
        $this->assertNull($schedule->catatan);
        // Pasien dan status tidak ikut berubah.
        $this->assertSame($this->subject->id, $schedule->id_pasien);
        $this->assertSame(ControlSchedule::STATUS_SCHEDULED, $schedule->status);
    }

    public function test_put_422_waktu_lewat_dan_jadwal_bentrok(): void
    {
        $this->schedule($this->subject, '2026-12-18', attributes: ['waktu_kontrol' => '09:00']);
        $schedule = $this->schedule($this->subject, '2026-12-18', attributes: ['waktu_kontrol' => '08:30']);
        $this->withToken('token-admin');
        $url = "/api/jadwal?id={$schedule->id}";

        $this->putJson($url, $this->body(['waktu_kontrol' => '09:00']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_kontrol');
        $this->putJson($url, $this->body(['tanggal_kontrol' => '2026-12-16', 'waktu_kontrol' => '09:59']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_kontrol');

        $this->assertSame('08:30', $schedule->fresh()->waktu_kontrol);
    }

    public function test_put_409_jadwal_selesai_atau_batal(): void
    {
        foreach ([ControlSchedule::STATUS_COMPLETED, ControlSchedule::STATUS_CANCELLED] as $status) {
            $schedule = $this->schedule($this->subject, '2026-12-18', $status);

            $this->withToken('token-admin')->putJson("/api/jadwal?id={$schedule->id}", $this->body(['poli_layanan' => 'Poli Jantung']))
                ->assertConflict();

            $this->assertSame('Poli Umum', $schedule->fresh()->poli_layanan);
        }
    }

    public function test_delete_jadwal_terjadwal_dan_batal(): void
    {
        foreach ([ControlSchedule::STATUS_SCHEDULED, ControlSchedule::STATUS_CANCELLED] as $status) {
            $schedule = $this->schedule($this->subject, '2026-12-18', $status);

            $this->withToken('token-admin')->deleteJson("/api/jadwal?id={$schedule->id}")->assertOk();

            $this->assertModelMissing($schedule);
        }
    }

    public function test_delete_409_jadwal_selesai(): void
    {
        $schedule = $this->schedule($this->subject, '2026-12-15', ControlSchedule::STATUS_COMPLETED);

        $this->withToken('token-admin')->deleteJson("/api/jadwal?id={$schedule->id}")->assertConflict();

        $this->assertModelExists($schedule);
    }

    public function test_delete_409_jadwal_yang_punya_reminder(): void
    {
        $schedule = $this->schedule($this->subject, '2026-12-18');
        EmailReminder::query()->create([
            'id_admin' => $this->subject->id_admin,
            'id_pasien' => $this->subject->id,
            'id_jadwal' => $schedule->id,
            'subjek' => 'Pengingat',
            'isi_pesan' => 'Halo',
            'email_tujuan' => $this->subject->email,
            'status_kirim' => EmailReminder::STATUS_FAILED,
        ]);

        $this->withToken('token-admin')->deleteJson("/api/jadwal?id={$schedule->id}")->assertConflict();

        $this->assertModelExists($schedule);
    }

    public function test_put_dan_delete_khusus_token_admin(): void
    {
        $schedule = $this->schedule($this->subject, '2026-12-18');
        $url = "/api/jadwal?id={$schedule->id}";

        $this->putJson($url, $this->body())->assertUnauthorized();
        $this->deleteJson($url)->assertUnauthorized();

        $this->withToken('token-baca');
        $this->putJson($url, $this->body(['poli_layanan' => 'Poli Jantung']))->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->assertSame('Poli Umum', $schedule->fresh()->poli_layanan);
    }

    public function test_put_dan_delete_400_id_kosong_atau_bukan_angka(): void
    {
        $this->withToken('token-admin');

        foreach (['/api/jadwal', '/api/jadwal?id=', '/api/jadwal?id=abc'] as $url) {
            $this->putJson($url, $this->body())->assertBadRequest();
            $this->deleteJson($url)->assertBadRequest();
        }
    }

    public function test_put_dan_delete_404_jadwal_tidak_ada(): void
    {
        $this->withToken('token-admin');

        $this->putJson('/api/jadwal?id=999', $this->body())->assertNotFound();
        $this->deleteJson('/api/jadwal?id=999')->assertNotFound();
    }

    public function test_put_400_json_rusak(): void
    {
        $schedule = $this->schedule($this->subject, '2026-12-18');

        $this->call('PUT', "/api/jadwal?id={$schedule->id}", server: [
            'HTTP_AUTHORIZATION' => 'Bearer token-admin',
            'CONTENT_TYPE' => 'application/json',
        ], content: '{rusak')->assertBadRequest();
    }

    public function test_422_poli_di_luar_daftar(): void
    {
        $this->withToken('token-admin')->postJson('/api/jadwal', $this->body(['poli_layanan' => 'Poli Gigi']))
            ->assertUnprocessable()->assertJsonValidationErrors('poli_layanan');

        $schedule = $this->schedule($this->subject, '2026-12-19');
        $this->withToken('token-admin')->putJson("/api/jadwal?id={$schedule->id}", $this->body(['poli_layanan' => 'Poli Gigi']))
            ->assertUnprocessable()->assertJsonValidationErrors('poli_layanan');
    }

    public function test_422_tanggal_lebih_dari_6_bulan(): void
    {
        $this->withToken('token-admin')->postJson('/api/jadwal', $this->body(['tanggal_kontrol' => '2027-06-17']))
            ->assertUnprocessable()->assertJsonValidationErrors('tanggal_kontrol');
        $this->withToken('token-admin')->postJson('/api/jadwal', $this->body(['tanggal_kontrol' => '2027-06-16']))
            ->assertCreated();
    }
}
