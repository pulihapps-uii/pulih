<?php

namespace Tests\Feature;

use App\Models\EmailReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** Pengiriman reminder lewat EmailJS. Tidak ada permintaan yang keluar ke internet. */
class EmailJsTransportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'emailjs',
            'services.emailjs' => [
                'service_id' => 'service_x',
                'template_id' => 'template_x',
                'public_key' => 'public_x',
                'private_key' => 'private_x',
            ],
        ]);

        Http::preventStrayRequests();
        Sleep::fake();
    }

    private function sendReminder(): EmailReminder
    {
        $patient = $this->patient(['nama_lengkap' => 'Siti Aminah', 'email' => 'siti@example.com']);

        $this->actingAs($this->admin(), 'admin')->post(route('admin.reminders.send'), [
            'id_pasien' => $patient->id,
            'subjek' => 'Pengingat Jadwal Kontrol',
            'isi_pesan' => 'Mohon datang tepat waktu.',
        ]);

        return EmailReminder::sole();
    }

    public function test_reminder_dikirim_ke_api_emailjs(): void
    {
        Http::fake(['api.emailjs.com/*' => Http::response('OK')]);

        $this->assertSame(EmailReminder::STATUS_SENT, $this->sendReminder()->status_kirim);

        Http::assertSent(fn (Request $request) => $request['service_id'] === 'service_x'
            && $request['template_id'] === 'template_x'
            && $request['user_id'] === 'public_x'
            && $request['accessToken'] === 'private_x'
            && $request['template_params']['to_email'] === 'siti@example.com'
            && $request['template_params']['subject'] === 'Pengingat Jadwal Kontrol'
            && str_contains($request['template_params']['message_html'], 'Siti Aminah')
            && $request['template_params']['to_name'] === 'Siti Aminah'
            && $request['template_params']['message'] === 'Mohon datang tepat waktu.'
            && $request['template_params']['schedule_poli'] === 'Lihat di web PULIH');
    }

    public function test_penolakan_emailjs_tercatat_gagal(): void
    {
        Http::fake(['api.emailjs.com/*' => Http::response('The recipients address is corrupted', 422)]);

        $this->assertSame(EmailReminder::STATUS_FAILED, $this->sendReminder()->status_kirim);
        Http::assertSentCount(1);
    }

    public function test_dicoba_sekali_lagi_bila_terkena_batas_kecepatan(): void
    {
        Http::fake(['api.emailjs.com/*' => Http::sequence()->push('Too Many Requests', 429)->push('OK')]);

        $this->assertSame(EmailReminder::STATUS_SENT, $this->sendReminder()->status_kirim);
        Http::assertSentCount(2);
    }

    public function test_tanpa_kunci_tidak_ada_permintaan_dan_tercatat_gagal(): void
    {
        config(['services.emailjs.private_key' => null]);
        Http::fake();

        $this->assertSame(EmailReminder::STATUS_FAILED, $this->sendReminder()->status_kirim);
        Http::assertNothingSent();
    }

    public function test_email_teks_polos_ikut_terkirim(): void
    {
        Http::fake(['api.emailjs.com/*' => Http::response('OK')]);

        Mail::raw("Tes <b>\nbaris dua", fn ($mail) => $mail->to('tes@example.com')->subject('Tes'));

        Http::assertSent(fn (Request $request) => str_contains($request['template_params']['message_html'], '&lt;b&gt;<br />'));
    }
}
