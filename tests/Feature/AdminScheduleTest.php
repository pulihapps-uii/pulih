<?php

namespace Tests\Feature;

use App\Mail\ControlReminderMail;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/** FR-04: Admin menambah jadwal dan menandainya selesai. */
class AdminScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tambah_jadwal(): void
    {
        $admin = $this->admin();
        $patient = $this->patient();

        $this->actingAs($admin, 'admin')->post(route('admin.schedules.store'), [
            'id_pasien' => $patient->id,
            'tanggal_kontrol' => '2026-12-18',
            'waktu_kontrol' => '08:30',
            'poli_layanan' => 'Poli Umum',
            // Status dari form diabaikan.
            'status' => ControlSchedule::STATUS_COMPLETED,
        ])->assertSessionHas('success');

        $schedule = ControlSchedule::sole();
        $this->assertSame(ControlSchedule::STATUS_SCHEDULED, $schedule->status);
        $this->assertSame('08:30', $schedule->waktu_kontrol);
        $this->assertSame($admin->id, $schedule->id_admin);
    }

    public function test_jadwal_tidak_boleh_di_masa_lalu(): void
    {
        $this->actingAs($this->admin(), 'admin')->post(route('admin.schedules.store'), [
            'id_pasien' => 999,
            'tanggal_kontrol' => '2026-12-15',
            'waktu_kontrol' => '8 pagi',
            'poli_layanan' => 'Poli Umum',
        ])->assertSessionHasErrors(['id_pasien', 'tanggal_kontrol', 'waktu_kontrol']);

        $this->assertSame(0, ControlSchedule::count());
    }

    public function test_jam_yang_sudah_lewat_hari_ini_ditolak(): void
    {
        $patient = $this->patient();
        $this->actingAs($this->admin(), 'admin');
        $data = ['id_pasien' => $patient->id, 'tanggal_kontrol' => '2026-12-16', 'poli_layanan' => 'Poli Umum'];

        // Sekarang 2026-12-16 10:00.
        $this->post(route('admin.schedules.store'), $data + ['waktu_kontrol' => '09:59'])
            ->assertSessionHasErrors('waktu_kontrol');
        $this->assertSame(0, ControlSchedule::count());

        $this->post(route('admin.schedules.store'), $data + ['waktu_kontrol' => '10:01'])
            ->assertSessionHas('success');
        $this->assertSame(1, ControlSchedule::count());
    }

    public function test_jadwal_bentrok_untuk_pasien_yang_sama_ditolak(): void
    {
        $patient = $this->patient();
        $this->schedule($patient, '2026-12-18', attributes: ['waktu_kontrol' => '08:30']);
        $this->schedule($patient, '2026-12-18', ControlSchedule::STATUS_CANCELLED, ['waktu_kontrol' => '09:00']);
        $this->actingAs($this->admin(), 'admin');
        $data = ['id_pasien' => $patient->id, 'tanggal_kontrol' => '2026-12-18', 'poli_layanan' => 'Poli Umum'];

        $this->post(route('admin.schedules.store'), $data + ['waktu_kontrol' => '08:30'])
            ->assertSessionHasErrors('waktu_kontrol');
        $this->assertSame(2, ControlSchedule::count());

        // Jadwal yang batal tidak menghalangi, begitu juga jadwal milik pasien lain.
        $this->post(route('admin.schedules.store'), $data + ['waktu_kontrol' => '09:00'])
            ->assertSessionHas('success');
        $this->post(route('admin.schedules.store'), ['id_pasien' => $this->patient()->id, 'waktu_kontrol' => '08:30'] + $data)
            ->assertSessionHas('success');
        $this->assertSame(4, ControlSchedule::count());
    }

    public function test_ubah_jadwal_tidak_bentrok_dengan_dirinya_sendiri(): void
    {
        $patient = $this->patient();
        $schedule = $this->schedule($patient, '2026-12-18', attributes: ['waktu_kontrol' => '08:30']);
        $this->schedule($patient, '2026-12-18', attributes: ['waktu_kontrol' => '09:00']);
        $this->actingAs($this->admin(), 'admin');
        $data = ['tanggal_kontrol' => '2026-12-18', 'poli_layanan' => 'Poli Jantung'];

        $this->put(route('admin.schedules.update', $schedule), $data + ['waktu_kontrol' => '08:30'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame('Poli Jantung', $schedule->fresh()->poli_layanan);

        $this->put(route('admin.schedules.update', $schedule), $data + ['waktu_kontrol' => '09:00'])
            ->assertSessionHasErrors('waktu_kontrol');
        $this->put(route('admin.schedules.update', $schedule), ['tanggal_kontrol' => '2026-12-16', 'waktu_kontrol' => '09:00'] + $data)
            ->assertSessionHasErrors('waktu_kontrol');
        $this->assertSame('08:30', $schedule->fresh()->waktu_kontrol);
    }

    public function test_tandai_selesai_memindahkan_ke_riwayat_pasien(): void
    {
        $patient = $this->patient();
        $schedule = $this->schedule($patient, '2026-12-16', attributes: ['catatan' => 'catatan lama']);

        $this->actingAs($this->admin(), 'admin')
            ->patch(route('admin.schedules.complete', $schedule))
            ->assertSessionHas('success');

        $this->assertSame('catatan lama', $schedule->fresh()->catatan);

        $histories = $this->actingAs($patient, 'patient')->get(route('patient.history.index'))->viewData('histories');
        $this->assertSame([$schedule->id], $histories->pluck('id')->all());
    }

    public function test_hanya_jadwal_hari_ini_atau_lewat_yang_bisa_ditandai_selesai(): void
    {
        $patient = $this->patient();
        $lewat = $this->schedule($patient, '2026-12-15');
        $besok = $this->schedule($patient, '2026-12-17');
        $this->actingAs($this->admin(), 'admin');

        // Hari ini 2026-12-16 (jadwal hari ini diuji di test sebelumnya).
        $this->patch(route('admin.schedules.complete', $besok))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('error');
        $this->assertSame(ControlSchedule::STATUS_SCHEDULED, $besok->fresh()->status);

        $this->patch(route('admin.schedules.complete', $lewat))->assertSessionHas('success');
        $this->assertSame(ControlSchedule::STATUS_COMPLETED, $lewat->fresh()->status);
    }

    public function test_jadwal_batal_tidak_bisa_ditandai_selesai(): void
    {
        $schedule = $this->schedule($this->patient(), '2026-12-18', ControlSchedule::STATUS_CANCELLED);

        $this->actingAs($this->admin(), 'admin')
            ->patch(route('admin.schedules.complete', $schedule))
            ->assertSessionHas('error');

        $this->assertSame(ControlSchedule::STATUS_CANCELLED, $schedule->fresh()->status);
    }

    public function test_ringkasan_dashboard(): void
    {
        $schedule = $this->schedule($this->patient(), '2026-12-18');
        EmailReminder::factory()->forSchedule($schedule)->failed()->create();

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.dashboard'))->assertOk();

        $this->assertSame(1, $response->viewData('patientCount'));
        $this->assertSame(1, $response->viewData('activeScheduleCount'));
        $this->assertSame(['queued' => 0, 'sent' => 0, 'failed' => 1], $response->viewData('reminderCounts'));
    }

    public function test_data_jadwal_hanya_berisi_kolom_yang_diizinkan(): void
    {
        $patient = $this->patient(['nama_lengkap' => 'Siti Aminah']);
        $schedule = $this->schedule($patient, '2026-12-18', attributes: ['waktu_kontrol' => '08:30', 'catatan' => 'CATATAN-MEDIS']);

        // assertExactJson gagal bila ada kolom tambahan, mis. NIK, email, atau catatan.
        $this->actingAs($this->admin(), 'admin')->getJson(route('admin.schedules.data'))
            ->assertOk()
            ->assertExactJson(['data' => [[
                'id' => $schedule->id,
                'nama_pasien' => 'Siti Aminah',
                'tanggal_kontrol' => '2026-12-18',
                'waktu_kontrol' => '08:30',
                'poli_layanan' => 'Poli Umum',
                'status' => ControlSchedule::STATUS_SCHEDULED,
            ]]]);
    }

    public function test_data_jadwal_mengikuti_pencarian_dan_maksimal_10(): void
    {
        $siti = $this->patient(['nama_lengkap' => 'Siti Aminah']);
        $budi = $this->patient(['nama_lengkap' => 'Budi Santoso']);
        $milikSiti = $this->schedule($siti, '2026-12-18');
        $jantung = $this->schedule($budi, '2026-12-19', attributes: ['poli_layanan' => 'Poli Jantung', 'catatan' => 'rahasia']);
        $this->actingAs($this->admin(), 'admin');
        $ids = fn (string $search) => $this->getJson(route('admin.schedules.data', ['search' => $search]))
            ->assertOk()->json('data.*.id');

        $this->assertSame([$milikSiti->id], $ids('siti'));
        $this->assertSame([$jantung->id], $ids('jantung'));
        // Sama seperti halaman jadwal: catatan tidak dicari, dan % bukan wildcard.
        $this->assertSame([], $ids('rahasia'));
        $this->assertSame([], $ids('%'));

        foreach (range(1, 10) as $hari) {
            $this->schedule($siti, today()->addDays($hari + 10)->toDateString());
        }
        $this->assertCount(10, $ids(''));
        $this->assertCount(10, $ids('siti'));
    }

    public function test_data_jadwal_ditolak_untuk_tamu_dan_pasien(): void
    {
        $patient = $this->patient();
        $this->schedule($patient, '2026-12-18');

        $this->getJson(route('admin.schedules.data'))->assertRedirect(route('admin.login'));
        $this->actingAs($patient, 'patient')
            ->getJson(route('admin.schedules.data'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_pagination_memakai_bootstrap_berbahasa_indonesia(): void
    {
        $patient = $this->patient();
        foreach (range(1, 16) as $day) {
            $this->schedule($patient, "2027-01-{$day}");
        }

        $links = (string) $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.index'))->viewData('schedules')->links();

        $this->assertStringContainsString('page-link', $links);
        $this->assertStringNotContainsString('<svg', $links);
        $this->assertStringContainsString('Menampilkan', $links);
        $this->assertStringContainsString('Berikutnya', $links);
    }

    public function test_poli_harus_dipilih_dari_daftar(): void
    {
        $patient = $this->patient();
        $input = ['id_pasien' => $patient->id, 'tanggal_kontrol' => '2026-12-18', 'waktu_kontrol' => '08:30'];
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.schedules.store'), $input + ['poli_layanan' => 'poli umum'])
            ->assertSessionHasErrors(['poli_layanan' => 'Pilih Poli/Layanan dari daftar.']);
        $this->post(route('admin.schedules.store'), $input + ['poli_layanan' => 'Kontrol PTM'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Kontrol PTM', ControlSchedule::sole()->poli_layanan);
    }

    public function test_poli_lama_di_luar_daftar_tetap_boleh_saat_diubah(): void
    {
        $schedule = $this->schedule($this->patient(), '2026-12-18', attributes: ['poli_layanan' => 'Poli Gigi']);
        $input = ['tanggal_kontrol' => '2026-12-18', 'waktu_kontrol' => '09:00'];
        $this->actingAs($this->admin(), 'admin');

        $this->put(route('admin.schedules.update', $schedule), $input + ['poli_layanan' => 'Poli Mata'])
            ->assertSessionHasErrors('poli_layanan');
        $this->put(route('admin.schedules.update', $schedule), $input + ['poli_layanan' => 'Poli Gigi'])
            ->assertSessionHasNoErrors();
        $this->assertSame('09:00', $schedule->fresh()->waktu_kontrol);
    }

    public function test_tanggal_kontrol_paling_jauh_6_bulan(): void
    {
        $patient = $this->patient();
        $input = ['id_pasien' => $patient->id, 'waktu_kontrol' => '08:30', 'poli_layanan' => 'Poli Umum'];
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.schedules.store'), $input + ['tanggal_kontrol' => '2027-06-17'])
            ->assertSessionHasErrors(['tanggal_kontrol' => 'Tanggal Kontrol paling jauh 6 bulan dari hari ini.']);
        $this->post(route('admin.schedules.store'), $input + ['tanggal_kontrol' => '2027-06-16'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, ControlSchedule::count());
    }

    public function test_batas_6_bulan_tidak_meleset_di_akhir_bulan(): void
    {
        // 31 Agustus + 6 bulan = 28 Februari, bukan melompat ke Maret.
        $this->travelTo('2026-08-31 09:00');
        $input = ['id_pasien' => $this->patient()->id, 'waktu_kontrol' => '08:30', 'poli_layanan' => 'Poli Umum'];
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.schedules.store'), $input + ['tanggal_kontrol' => '2027-03-01'])
            ->assertSessionHasErrors('tanggal_kontrol');
        $this->post(route('admin.schedules.store'), $input + ['tanggal_kontrol' => '2027-02-28'])
            ->assertSessionHasNoErrors();
    }

    public function test_batal_oleh_petugas_mengirim_email_yang_tercatat(): void
    {
        Mail::fake();
        $schedule = $this->schedule($this->patient(), '2026-12-18', attributes: ['waktu_kontrol' => '08:30', 'catatan' => 'Cek gula darah.']);
        $this->actingAs($this->admin(), 'admin');

        $this->patch(route('admin.schedules.cancel', $schedule))->assertSessionHas('success')->assertSessionMissing('warning');

        $email = EmailReminder::sole();
        $this->assertSame('Jadwal kontrol dibatalkan', $email->subjek);
        $this->assertSame('Jadwal kontrol Anda pada Jumat, 18 Desember 2026 pukul 08:30 WIB dibatalkan oleh petugas. Silakan hubungi petugas administrasi untuk jadwal pengganti.', $email->isi_pesan);
        $this->assertSame(EmailReminder::STATUS_SENT, $email->status_kirim);
        $this->assertNull($email->id_jadwal);
        Mail::assertSent(ControlReminderMail::class, function (ControlReminderMail $mail) {
            $mail->assertSeeInHtml('Jadwal kontrol dibatalkan')->assertDontSeeInHtml('Pengingat jadwal kontrol Anda.')
                ->assertDontSeeInHtml('Poli Umum')->assertDontSeeInHtml('gula darah');

            return true;
        });

        // Klik kedua tidak mengubah apa pun dan tidak mengirim email lagi.
        $this->patch(route('admin.schedules.cancel', $schedule))->assertSessionHas('error');
        Mail::assertSentCount(1);
        $this->assertSame(1, EmailReminder::count());
    }

    public function test_email_gagal_jadwal_tetap_batal(): void
    {
        $schedule = $this->schedule($this->patient(), '2026-12-18');
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP mati'));

        $this->actingAs($this->admin(), 'admin')->patch(route('admin.schedules.cancel', $schedule))
            ->assertSessionHas('warning', 'Jadwal dibatalkan, tetapi email ke pasien gagal. Kirim ulang dari Reminder Email.')
            ->assertSessionMissing('success');

        $this->assertSame(ControlSchedule::STATUS_CANCELLED, $schedule->fresh()->status);
        $this->assertSame(EmailReminder::STATUS_FAILED, EmailReminder::sole()->status_kirim);
    }
}
