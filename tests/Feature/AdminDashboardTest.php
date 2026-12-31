<?php

namespace Tests\Feature;

use App\Models\ControlSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function charts(): array
    {
        return $this->actingAs($this->admin(), 'admin')->get(route('admin.dashboard'))->assertOk()->viewData('charts');
    }

    public function test_grafik_dashboard_menghitung_data_jadwal(): void
    {
        $this->travelTo('2026-12-23 11:00');
        $patient = $this->patient();
        $add = fn (string $day, string $status, string $poli = 'Cek Tensi') => ControlSchedule::factory()->create([
            'id_pasien' => $patient->id, 'tanggal_kontrol' => $day, 'status' => $status, 'poli_layanan' => $poli,
        ]);
        $add('2026-12-23', 'completed');
        $add('2026-12-23', 'scheduled');
        $add('2026-12-21', 'cancelled');
        $add('2026-12-01', 'completed', 'Poli Jantung');
        $add('2026-07-01', 'completed');
        $add('2026-06-30', 'completed');
        $add('2026-12-28', 'scheduled');
        $add('2026-12-28', 'scheduled');
        $add('2026-12-28', 'cancelled');
        // Terlewat dan belum ditandai selesai: bukan jadwal mendatang.
        $add('2026-12-20', 'scheduled');

        $charts = $this->charts();

        $this->assertCount(7, $charts['visits']['week']);
        // Jadwal 28 Des belum tiba: pembatalannya dihitung pada hari ini.
        $this->assertSame(['label' => 'Rab 23', 'title' => 'Rabu, 23 Des', 'completed' => 1, 'cancelled' => 1], $charts['visits']['week'][6]);
        $this->assertSame(1, $charts['visits']['week'][4]['cancelled']);
        $this->assertSame(['26 Nov–2 Des', '3–9 Des', '10–16 Des', '17–23 Des'], array_column($charts['visits']['month'], 'label'));
        $this->assertSame([1, 0, 0, 1], array_column($charts['visits']['month'], 'completed'));
        $this->assertCount(12, $charts['visits']['year']);
        $this->assertSame([0, 0, 0, 0, 0, 1, 1, 0, 0, 0, 0, 2], array_column($charts['visits']['year'], 'completed'));
        $this->assertSame('Januari 2026', $charts['visits']['year'][0]['title']);
        $this->assertSame([$charts['visits']['week'][6]], $charts['visits']['day']);
        // Data paling lama setahun: "semua" per bulan, mulai dari bulan data pertama.
        $this->assertSame(array_slice($charts['visits']['year'], 5), $charts['visits']['all']);
        $this->assertSame(2, $charts['completedThisMonth']);
        $this->assertSame(['total' => 2, 'completed' => 1], $charts['today']);
        $this->assertSame(3, $charts['upcoming']);
        $this->assertSame(2, $charts['nextWeek']);
        $this->assertCount(84, $charts['density']);
        // Penanda bulan hanya pada tanggal 1.
        $this->assertSame([11 => 'Jan', 42 => 'Feb', 70 => 'Mar'], array_filter(array_column($charts['density'], 'month')));
        $this->assertNull($charts['density'][1]['total']);
        $this->assertSame(2, $charts['density'][2]['total']);
        $this->assertSame(['day' => 28, 'title' => 'Senin, 28 Des', 'total' => 2, 'month' => null, 'level' => 2], $charts['density'][7]);
        $this->assertSame([['name' => 'Cek Tensi', 'total' => 1], ['name' => 'Poli Jantung', 'total' => 1]], $charts['services']);
    }

    public function test_grafik_semua_per_tahun_bila_data_lebih_dari_setahun(): void
    {
        $patient = $this->patient();
        foreach (['2024-03-05' => 'completed', '2025-07-01' => 'cancelled', '2026-12-10' => 'completed'] as $day => $status) {
            ControlSchedule::factory()->create(['id_pasien' => $patient->id, 'tanggal_kontrol' => $day, 'status' => $status]);
        }

        $all = $this->charts()['visits']['all'];

        $this->assertSame(['2024', '2025', '2026'], array_column($all, 'label'));
        $this->assertSame([1, 0, 1], array_column($all, 'completed'));
        $this->assertSame([0, 1, 0], array_column($all, 'cancelled'));
    }

    public function test_grafik_dashboard_tanpa_data(): void
    {
        $charts = $this->charts();

        $this->assertSame(0, $charts['completedThisMonth']);
        $this->assertSame(['Des'], array_column($charts['visits']['all'], 'label'));
        $this->assertSame([], $charts['services']);
        $this->assertSame(['total' => 0, 'completed' => 0], $charts['today']);
    }
}
