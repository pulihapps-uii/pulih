<?php

namespace Tests\Feature;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use App\Models\ScheduleChangeRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** Pasien mengajukan ganti/batal jadwal; jadwal baru berubah setelah admin menyetujui. */
class ScheduleChangeTest extends TestCase
{
    use RefreshDatabase;

    private Patient $subject;

    private ControlSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->patient();
        $this->schedule = $this->schedule($this->subject, '2026-12-18', attributes: ['waktu_kontrol' => '08:30']);
    }

    private function ask(array $data = [], ?ControlSchedule $schedule = null)
    {
        return $this->actingAs($this->subject, 'patient')->post(route('patient.schedules.request', $schedule ?? $this->schedule), $data + [
            'jenis' => 'reschedule',
            'tanggal_baru' => '2026-12-21',
            'waktu_baru' => '10:00',
            'alasan' => 'Ada keperluan keluarga.',
        ]);
    }

    private function decide(string $action, array $data = [])
    {
        return $this->actingAs($this->admin(), 'admin')
            ->patch(route("admin.requests.{$action}", ScheduleChangeRequest::query()->latest('id')->value('id')), $data);
    }

    private function assertScheduleUntouched(): void
    {
        $schedule = $this->schedule->fresh();

        $this->assertSame('2026-12-18', $schedule->tanggal_kontrol->toDateString());
        $this->assertSame('08:30', $schedule->waktu_kontrol);
        $this->assertSame(ControlSchedule::STATUS_SCHEDULED, $schedule->status);
    }

    public function test_permintaan_tersimpan_tanpa_mengubah_jadwal(): void
    {
        $this->ask()->assertRedirect(route('patient.schedules.show', $this->schedule))->assertSessionHas('success');

        $change = ScheduleChangeRequest::query()->sole();
        $this->assertSame(ScheduleChangeRequest::STATUS_PENDING, $change->status);
        $this->assertSame('2026-12-18', $change->tanggal_lama->toDateString());
        $this->assertSame('2026-12-21', $change->tanggal_baru->toDateString());
        $this->assertScheduleUntouched();
    }

    public function test_disetujui_maka_tanggal_dan_jam_berubah(): void
    {
        $this->ask();

        $this->decide('approve')->assertRedirect(route('admin.schedules.index'))->assertSessionHas('success');

        $this->assertSame('2026-12-21', $this->schedule->fresh()->tanggal_kontrol->toDateString());
        $this->assertSame('10:00', $this->schedule->fresh()->waktu_kontrol);
        $change = ScheduleChangeRequest::query()->sole();
        $this->assertSame(ScheduleChangeRequest::STATUS_APPROVED, $change->status);
        $this->assertNotNull($change->id_admin);
    }

    public function test_pembatalan_disetujui(): void
    {
        $this->ask(['jenis' => 'cancel', 'tanggal_baru' => '', 'waktu_baru' => '']);
        $this->assertScheduleUntouched();

        $this->decide('approve')->assertSessionHas('success');

        $this->assertSame(ControlSchedule::STATUS_CANCELLED, $this->schedule->fresh()->status);
    }

    public function test_ditolak_maka_jadwal_tetap_dan_pasien_bisa_mengajukan_lagi(): void
    {
        $this->ask();

        $this->decide('reject', ['catatan_admin' => 'Dokter tidak praktik hari itu.'])->assertSessionHas('success');

        $this->assertScheduleUntouched();
        $this->assertSame('Dokter tidak praktik hari itu.', ScheduleChangeRequest::query()->sole()->catatan_admin);
        $this->ask()->assertSessionHas('success');
        $this->assertSame(2, ScheduleChangeRequest::count());
    }

    public function test_satu_permintaan_menunggu_per_jadwal(): void
    {
        $this->ask();

        $this->ask(['tanggal_baru' => '2026-12-22'])->assertSessionHas('error');

        $this->assertSame(1, ScheduleChangeRequest::count());
    }

    public function test_permintaan_yang_sudah_diputuskan_tidak_bisa_diputuskan_lagi(): void
    {
        $this->ask();
        $this->decide('reject');

        $this->decide('approve')->assertSessionHas('error');
        $this->decide('reject')->assertSessionHas('error');

        $this->assertScheduleUntouched();
    }

    public static function isianSalah(): array
    {
        return [
            'tanggal sudah lewat' => [['tanggal_baru' => '2026-12-15'], 'tanggal_baru'],
            'jam hari ini sudah lewat' => [['tanggal_baru' => '2026-12-16', 'waktu_baru' => '09:00'], 'waktu_baru'],
            'sama dengan jadwal sekarang' => [['tanggal_baru' => '2026-12-18', 'waktu_baru' => '08:30'], 'waktu_baru'],
            'tanpa tanggal' => [['tanggal_baru' => ''], 'tanggal_baru'],
            'tanpa alasan' => [['alasan' => ''], 'alasan'],
            'jenis asing' => [['jenis' => 'hapus'], 'jenis'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_ditolak(array $data, string $field): void
    {
        $this->ask($data)->assertSessionHasErrors($field);

        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public function test_bentrok_dengan_jadwal_lain_ditolak_saat_mengajukan_dan_saat_menyetujui(): void
    {
        $other = $this->schedule($this->subject, '2026-12-21', attributes: ['waktu_kontrol' => '10:00']);
        $this->ask()->assertSessionHasErrors('waktu_baru');

        $other->delete();
        $this->ask()->assertSessionHas('success');
        // Bentrok baru muncul setelah permintaan dikirim.
        $this->schedule($this->subject, '2026-12-21', attributes: ['waktu_kontrol' => '10:00']);

        $this->decide('approve')->assertSessionHas('error');

        $this->assertScheduleUntouched();
    }

    private function editByAdmin(array $data)
    {
        return $this->actingAs($this->admin(), 'admin')->put(route('admin.schedules.update', $this->schedule), $data + [
            'tanggal_kontrol' => '2026-12-18',
            'waktu_kontrol' => '08:30',
            'poli_layanan' => $this->schedule->poli_layanan,
        ]);
    }

    public function test_petugas_memindah_jadwal_menutup_permintaan_lama(): void
    {
        $this->ask();

        $this->editByAdmin(['tanggal_kontrol' => '2026-12-28'])->assertSessionHas('success');

        $change = ScheduleChangeRequest::query()->sole();
        $this->assertSame(ScheduleChangeRequest::STATUS_REJECTED, $change->status);
        $this->assertSame('Jadwal sudah diubah petugas.', $change->catatan_admin);
        $this->decide('approve')->assertSessionHas('error');
        $this->assertSame('2026-12-28', $this->schedule->fresh()->tanggal_kontrol->toDateString());
    }

    public function test_mengubah_catatan_saja_tidak_menutup_permintaan(): void
    {
        $this->ask();

        $this->editByAdmin(['catatan' => 'Bawa buku kontrol.'])->assertSessionHas('success');

        $this->assertSame(ScheduleChangeRequest::STATUS_PENDING, ScheduleChangeRequest::query()->sole()->status);
    }

    public function test_permintaan_untuk_jadwal_yang_sudah_berubah_tidak_bisa_disetujui(): void
    {
        $this->ask();
        // Berubah lewat jalur lain, mis. langsung di database.
        $this->schedule->update(['tanggal_kontrol' => '2026-12-29']);

        $this->decide('approve')->assertSessionHas('error');

        $this->assertSame('2026-12-29', $this->schedule->fresh()->tanggal_kontrol->toDateString());
    }

    public function test_tidak_bisa_disetujui_bila_waktu_yang_diminta_sudah_lewat(): void
    {
        $this->ask();
        $this->travelTo('2026-12-22 08:00:00');

        $this->decide('approve')->assertSessionHas('error');

        $this->assertScheduleUntouched();
    }

    public function test_jadwal_yang_sudah_lewat_atau_tidak_aktif_tidak_bisa_diajukan(): void
    {
        $past = $this->schedule($this->subject, '2026-12-15');
        $cancelled = $this->schedule($this->subject, '2026-12-19', ControlSchedule::STATUS_CANCELLED);

        foreach ([$past, $cancelled] as $schedule) {
            $this->ask(schedule: $schedule)->assertSessionHas('error');
        }

        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public function test_jadwal_pasien_lain_404(): void
    {
        $foreign = $this->schedule($this->patient(), '2026-12-18');

        $this->ask(schedule: $foreign)->assertNotFound();

        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public function test_tamu_tidak_bisa_mengajukan_dan_pasien_tidak_bisa_menyetujui(): void
    {
        $this->post(route('patient.schedules.request', $this->schedule))->assertRedirect(route('patient.login'));

        $this->ask();
        $id = ScheduleChangeRequest::query()->value('id');

        $this->patch(route('admin.requests.approve', $id))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.requests.reject', $id))->assertRedirect(route('admin.login'));
        $this->assertScheduleUntouched();
    }

    public function test_admin_membatalkan_jadwal_menutup_permintaan_yang_menunggu(): void
    {
        $this->ask();

        $this->actingAs($this->admin(), 'admin')->patch(route('admin.schedules.cancel', $this->schedule));

        $this->assertSame(ScheduleChangeRequest::STATUS_REJECTED, ScheduleChangeRequest::query()->sole()->status);
    }

    public function test_pasien_diberi_tahu_lewat_email_tanpa_alasan_maupun_catatan(): void
    {
        $this->ask(['alasan' => 'Sedang kambuh.']);
        $this->decide('approve')->assertSessionHas('success');

        $email = EmailReminder::query()->sole();
        $this->assertSame('Permintaan ganti jadwal disetujui', $email->subjek);
        $this->assertStringContainsString('21 Desember 2026 pukul 10:00 WIB', $email->isi_pesan);
        $this->assertStringNotContainsString('kambuh', $email->isi_pesan);
        $this->assertSame(EmailReminder::STATUS_SENT, $email->status_kirim);
        $this->assertSame($this->schedule->id, $email->id_jadwal);
    }

    public function test_email_penolakan_dan_pembatalan(): void
    {
        $this->ask();
        $this->decide('reject', ['catatan_admin' => 'Catatan internal.']);
        $rejected = EmailReminder::query()->sole();
        $this->assertSame('Permintaan ganti jadwal ditolak', $rejected->subjek);
        $this->assertStringContainsString('18 Desember 2026 pukul 08:30 WIB', $rejected->isi_pesan);
        $this->assertStringNotContainsString('Catatan internal', $rejected->isi_pesan);

        $this->ask(['jenis' => 'cancel']);
        $this->decide('approve');
        $cancelled = EmailReminder::query()->latest('id')->first();
        $this->assertSame('Permintaan pembatalan disetujui', $cancelled->subjek);
        // Jadwal batal tidak dilampirkan sebagai jadwal aktif.
        $this->assertNull($cancelled->id_jadwal);
    }

    public function test_email_gagal_tidak_membatalkan_keputusan(): void
    {
        $this->ask();
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP mati'));

        $this->decide('approve')->assertSessionHas('success')->assertSessionHas('warning');

        $this->assertSame('2026-12-21', $this->schedule->fresh()->tanggal_kontrol->toDateString());
        $this->assertSame(EmailReminder::STATUS_FAILED, EmailReminder::query()->sole()->status_kirim);
    }

    public function test_pasien_menarik_permintaan_yang_menunggu(): void
    {
        $this->ask();
        $id = ScheduleChangeRequest::query()->value('id');

        $this->delete(route('patient.schedules.request.withdraw', $this->schedule))->assertSessionHas('success');

        $this->assertSame(0, ScheduleChangeRequest::count());
        $this->assertScheduleUntouched();
        // Admin yang halamannya belum dimuat ulang mendapat pesan, bukan 404.
        $this->actingAs($this->admin(), 'admin')->patch(route('admin.requests.approve', $id))
            ->assertRedirect(route('admin.schedules.index'))->assertSessionHas('error');
    }

    public function test_yang_sudah_diputuskan_atau_milik_orang_lain_tidak_bisa_ditarik(): void
    {
        $this->ask();
        $this->decide('reject');

        $this->actingAs($this->subject, 'patient')
            ->delete(route('patient.schedules.request.withdraw', $this->schedule))->assertSessionHas('error');
        $this->assertSame(1, ScheduleChangeRequest::count());

        $this->actingAs($this->patient(), 'patient')
            ->delete(route('patient.schedules.request.withdraw', $this->schedule))->assertNotFound();
    }

    public function test_tanggal_baru_paling_jauh_6_bulan(): void
    {
        $this->ask(['tanggal_baru' => '2027-06-17'])
            ->assertSessionHasErrors(['tanggal_baru' => 'Tanggal baru paling jauh 6 bulan dari hari ini.']);
        $this->assertSame(0, ScheduleChangeRequest::count());

        $this->ask(['tanggal_baru' => '2027-06-16'])->assertSessionHasNoErrors();
        $this->assertSame(1, ScheduleChangeRequest::count());
    }

    public function test_menyetujui_pembatalan_hanya_mengirim_satu_email(): void
    {
        Mail::fake();
        $this->ask(['jenis' => 'cancel']);
        $this->decide('approve');
        // Tombol batalkan petugas sesudahnya tidak mengirim email kedua.
        $this->patch(route('admin.schedules.cancel', $this->schedule))->assertSessionHas('error');

        Mail::assertSentCount(1);
        $this->assertSame('Permintaan pembatalan disetujui', EmailReminder::sole()->subjek);
    }
}
