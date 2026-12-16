<?php

namespace Tests\Feature;

use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
