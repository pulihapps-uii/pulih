<?php

namespace Tests\Feature;

use App\Mail\ControlReminderMail;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** BR-04, BR-06, BR-07 / FR-05, FR-06, FR-12: reminder lewat email. */
class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private Patient $recipient;

    private ControlSchedule $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->recipient = $this->patient(['nama_lengkap' => 'Siti Aminah', 'email' => 'siti@example.com']);
        $this->appointment = $this->schedule($this->recipient, '2026-12-18', attributes: [
            'waktu_kontrol' => '08:30',
            'poli_layanan' => 'Poli Jantung',
            'catatan' => 'CATATAN-MEDIS',
        ]);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'id_pasien' => $this->recipient->id,
            'id_jadwal' => $this->appointment->id,
            'subjek' => 'Pengingat Jadwal Kontrol',
            'isi_pesan' => 'Mohon datang tepat waktu.',
        ];
    }

    public function test_reminder_terkirim_dan_tercatat_lengkap(): void
    {
        Mail::fake();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.reminders.send'), $this->form())
            ->assertSessionHas('success');

        $reminder = EmailReminder::sole();
        $this->assertSame(EmailReminder::STATUS_SENT, $reminder->status_kirim);
        $this->assertSame($admin->id, $reminder->id_admin);
        $this->assertSame($this->recipient->id, $reminder->id_pasien);
        $this->assertSame('siti@example.com', $reminder->email_tujuan);
        $this->assertNotNull($reminder->dikirim_pada);
        Mail::assertSent(ControlReminderMail::class, fn (ControlReminderMail $mail) => $mail->hasTo('siti@example.com'));
    }

    public function test_gagal_kirim_tercatat_lalu_bisa_dikirim_ulang(): void
    {
        // Server SMTP yang tidak ada, sehingga pengiriman benar-benar gagal.
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2]]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.reminders.send'), $this->form())
            ->assertSessionHas('error');

        $reminder = EmailReminder::sole();
        $this->assertSame(EmailReminder::STATUS_FAILED, $reminder->status_kirim);
        $this->assertNull($reminder->dikirim_pada);

        Mail::fake();
        $this->post(route('admin.reminders.resend', $reminder))->assertSessionHas('success');

        $this->assertSame(EmailReminder::STATUS_SENT, $reminder->fresh()->status_kirim);
        $this->assertSame(1, EmailReminder::count());
        Mail::assertSent(ControlReminderMail::class, 1);
    }

    public function test_yang_sudah_terkirim_tidak_bisa_dikirim_ulang(): void
    {
        Mail::fake();
        $reminder = EmailReminder::factory()->forSchedule($this->appointment)->sent()->create();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.reminders.resend', $reminder))
            ->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_antrean_lebih_dari_5_menit_bisa_dikirim_ulang(): void
    {
        Mail::fake();
        $factory = EmailReminder::factory()->forSchedule($this->appointment);
        $baru = $factory->create(['created_at' => now()->subMinutes(4)]);
        $lama = $factory->create(['created_at' => now()->subMinutes(6)]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.reminders.resend', $baru))->assertSessionHas('error');
        Mail::assertNothingSent();

        $this->post(route('admin.reminders.resend', $lama))->assertSessionHas('success');
        Mail::assertSent(ControlReminderMail::class, 1);
        $this->assertSame(EmailReminder::STATUS_SENT, $lama->fresh()->status_kirim);
        $this->assertSame(EmailReminder::STATUS_QUEUED, $baru->fresh()->status_kirim);
    }

    public function test_dua_klik_bersamaan_hanya_mengirim_satu_email(): void
    {
        $reminder = EmailReminder::factory()->forSchedule($this->appointment)
            ->create(['created_at' => now()->subMinutes(6)]);
        $service = app(ReminderService::class);
        // Salinan yang dibaca sebelum klik pertama selesai.
        $salinan = $reminder->fresh();

        // Klik kedua masuk tepat saat email dari klik pertama sedang dikirim.
        $klikKedua = [];
        Event::listen(MessageSending::class, function () use (&$klikKedua, $service, $salinan) {
            if ($klikKedua === []) {
                $klikKedua[] = 'berjalan';
                $klikKedua[] = $service->resend($salinan);
            }
        });

        $this->assertNotNull($service->resend($reminder));
        $this->assertSame(['berjalan', null], $klikKedua);
        // Klik yang datang sesudahnya dengan salinan lama juga ditolak.
        $this->assertNull($service->resend($salinan));
        $this->assertCount(1, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_jadwal_batal_tidak_diingatkan_lagi(): void
    {
        Mail::fake();
        $reminder = EmailReminder::factory()->forSchedule($this->appointment)->failed()->create();
        $this->appointment->update(['status' => ControlSchedule::STATUS_CANCELLED]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.reminders.resend', $reminder))
            ->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_jadwal_milik_pasien_lain_ditolak(): void
    {
        Mail::fake();
        $other = $this->schedule($this->patient(), '2026-12-20');

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.reminders.send'), $this->form(['id_jadwal' => $other->id]))
            ->assertSessionHasErrors('id_jadwal');

        Mail::assertNothingSent();
    }

    public function test_isi_email_tanpa_data_medis(): void
    {
        $reminder = EmailReminder::factory()->forSchedule($this->appointment)->create(['isi_pesan' => '<b>tebal</b>']);

        $mail = new ControlReminderMail($reminder);

        $mail->assertSeeInHtml('Siti Aminah')
            ->assertSeeInHtml('Jumat, 18 Desember 2026')
            ->assertSeeInHtml('Pukul 08:30 WIB')
            ->assertSeeInHtml('Puskesmas PULIH')
            // Teks dari admin tidak boleh menjadi HTML.
            ->assertDontSeeInHtml('<b>tebal</b>', false)
            ->assertDontSeeInHtml('Jantung')
            ->assertDontSeeInHtml('CATATAN-MEDIS')
            ->assertDontSeeInHtml($this->recipient->nik);
    }

    public function test_hanya_admin_yang_bisa_mengirim(): void
    {
        Mail::fake();

        $this->actingAs($this->recipient, 'patient')
            ->post(route('admin.reminders.send'), $this->form())
            ->assertRedirect(route('admin.login'));

        Mail::assertNothingSent();
        $this->assertSame(0, EmailReminder::count());
    }
}
