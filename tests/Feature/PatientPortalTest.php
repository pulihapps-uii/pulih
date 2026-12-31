<?php

namespace Tests\Feature;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BR-05 / FR-08 s.d. FR-10: portal hanya baca, dan hanya data milik sendiri. */
class PatientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_pasien_tidak_bisa_membuka_jadwal_pasien_lain(): void
    {
        $patientA = $this->patient();
        $theirs = $this->schedule($this->patient(), '2026-12-20');

        $this->actingAs($patientA, 'patient')
            ->get(route('patient.schedules.show', $theirs))
            ->assertNotFound();
    }

    public function test_detail_jadwal_sendiri_beserta_reminder(): void
    {
        $patient = $this->patient();
        $mine = $this->schedule($patient, '2026-12-20');
        EmailReminder::factory()->forSchedule($mine)->sent()->create();

        $response = $this->actingAs($patient, 'patient')->get(route('patient.schedules.show', $mine))->assertOk();

        $this->assertTrue($response->viewData('schedule')->is($mine));
        $this->assertCount(1, $response->viewData('reminders'));
    }

    public function test_semua_halaman_hanya_memuat_data_sendiri(): void
    {
        $patient = $this->patient();
        $other = $this->patient();
        $upcoming = $this->schedule($patient, '2026-12-18');
        $done = $this->schedule($patient, '2026-11-01', ControlSchedule::STATUS_COMPLETED);
        $this->schedule($other, '2026-12-17');
        $this->schedule($other, '2026-12-01', ControlSchedule::STATUS_COMPLETED);
        $this->actingAs($patient, 'patient');

        $dashboard = $this->get(route('patient.dashboard'));
        $this->assertTrue($dashboard->viewData('nextSchedule')->is($upcoming));
        $this->assertSame([$upcoming->id], $dashboard->viewData('upcomingSchedules')->pluck('id')->all());
        $this->assertSame([$done->id], $dashboard->viewData('recentHistory')->pluck('id')->all());

        $this->assertSame([$upcoming->id], $this->get(route('patient.schedules.index'))->viewData('schedules')->pluck('id')->all());
        $this->assertSame([$done->id], $this->get(route('patient.history.index'))->viewData('histories')->pluck('id')->all());
    }

    public function test_jadwal_lewat_dan_batal_bukan_jadwal_mendatang(): void
    {
        $patient = $this->patient();
        $this->schedule($patient, '2026-12-15');
        $this->schedule($patient, '2026-12-17', ControlSchedule::STATUS_CANCELLED);
        $today = $this->schedule($patient, '2026-12-16');

        $response = $this->actingAs($patient, 'patient')->get(route('patient.dashboard'));

        $this->assertSame([$today->id], $response->viewData('upcomingSchedules')->pluck('id')->all());
    }

    public function test_filter_dan_pencarian_beranda(): void
    {
        $patient = $this->patient();
        $this->schedule($patient, '2026-12-18');
        $heart = $this->schedule($patient, '2026-12-30', attributes: ['poli_layanan' => 'Poli Jantung']);
        $this->schedule($patient, '2026-11-01', ControlSchedule::STATUS_COMPLETED);
        $this->actingAs($patient, 'patient');

        $this->assertCount(0, $this->get('/?filter=jadwal')->viewData('recentHistory'));
        $this->assertCount(0, $this->get('/?filter=riwayat')->viewData('upcomingSchedules'));
        $this->assertSame([$heart->id], $this->get('/?search=jantung')->viewData('upcomingSchedules')->pluck('id')->all());
        $this->assertCount(0, $this->get('/?search=%25')->viewData('upcomingSchedules'));
    }

    public function test_kalender_mingguan(): void
    {
        $patient = $this->patient();
        $this->schedule($patient, '2026-12-16');
        $this->schedule($patient, '2026-12-21');
        $this->actingAs($patient, 'patient');

        $weekDays = $this->get(route('patient.schedules.index'))->viewData('weekDays');
        $this->assertCount(7, $weekDays);
        $this->assertSame('2026-12-14', $weekDays->first()['date']->toDateString());
        $this->assertSame([false, false, true, false, false, false, false], $weekDays->pluck('hasSchedule')->all());

        $this->assertCount(1, $this->get('/jadwal?date=2026-12-21')->viewData('schedules'));
        $this->assertCount(1, $this->get('/jadwal?week=2026-12-23')->viewData('schedules'));
        // Tanggal ngawur diabaikan.
        $this->assertCount(2, $this->get('/jadwal?date=2026-02-31')->assertOk()->viewData('schedules'));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['patient.dashboard', 'patient.schedules.index', 'patient.history.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('patient.login'));
        }
    }

    public function test_jadwal_terlewat_yang_belum_ditandai_selesai_tetap_terlihat_di_riwayat(): void
    {
        $patient = $this->patient();
        $overdue = $this->schedule($patient, '2026-12-10');
        $today = $this->schedule($patient, '2026-12-16');

        $this->actingAs($patient, 'patient');

        $this->assertSame([$overdue->id], $this->get(route('patient.history.index'))->viewData('histories')->pluck('id')->all());
        $this->assertSame([$today->id], $this->get(route('patient.dashboard'))->viewData('upcomingSchedules')->pluck('id')->all());
        $this->assertTrue($overdue->isOverdue());
        $this->assertFalse($today->isOverdue());
    }

    public function test_jadwal_yang_dibatalkan_petugas_masuk_riwayat(): void
    {
        $patient = $this->patient();
        $cancelled = $this->schedule($patient, '2026-12-20');
        $done = $this->schedule($patient, '2026-11-01', ControlSchedule::STATUS_COMPLETED);
        $this->actingAs($this->admin(), 'admin')->patch(route('admin.schedules.cancel', $cancelled));

        $this->actingAs($patient, 'patient');
        $dashboard = $this->get(route('patient.dashboard'));
        // Tanggal terbaru dulu, dan tidak ikut di jadwal mendatang.
        $this->assertSame([$cancelled->id, $done->id], $dashboard->viewData('recentHistory')->pluck('id')->all());
        $this->assertSame([], $dashboard->viewData('upcomingSchedules')->pluck('id')->all());
        $this->assertNull($dashboard->viewData('nextSchedule'));
        $this->assertSame([$cancelled->id, $done->id], $this->get(route('patient.history.index'))->viewData('histories')->pluck('id')->all());
        $this->assertSame([], $this->get(route('patient.schedules.index'))->viewData('schedules')->pluck('id')->all());

        $this->actingAs($this->patient(), 'patient');
        $this->assertSame([], $this->get(route('patient.history.index'))->viewData('histories')->pluck('id')->all());
        $this->assertSame([], $this->get(route('patient.dashboard'))->viewData('recentHistory')->pluck('id')->all());
        $this->get(route('patient.schedules.show', $cancelled))->assertNotFound();
    }
}
