<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ControlSchedule;
use App\Models\Patient;
use Illuminate\Support\Carbon;

/**
 * Angka untuk grafik di dashboard admin. Semua dihitung dari tabel yang sudah ada.
 */
class DashboardCharts
{
    private const WEEKS = 4;

    private const DENSITY_WEEKS = 12;

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $visits = $this->visits();

        return [
            'visits' => $visits,
            'density' => $this->density(),
            'services' => $this->services(),
            'today' => $this->today(),
            'newPatients' => Patient::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'upcoming' => ControlSchedule::query()->upcoming()->count(),
            'nextWeek' => ControlSchedule::query()->upcoming()
                ->whereDate('tanggal_kontrol', '>=', today()->addWeek()->startOfWeek(Carbon::MONDAY))
                ->whereDate('tanggal_kontrol', '<=', today()->addWeek()->endOfWeek(Carbon::SUNDAY))
                ->count(),
            'completedThisMonth' => end($visits['year'])['completed'],
        ];
    }

    /**
     * Kontrol selesai dan dibatalkan sampai hari ini: hari ini, 7 hari, 4 minggu, 12 bulan, dan semua data.
     * Pembatalan jadwal yang tanggalnya belum tiba dihitung pada hari dibatalkannya.
     * `all` per bulan bila datanya paling lama setahun, selebihnya per tahun.
     *
     * @return array<string, list<array{label: string, title: string, completed: int, cancelled: int}>>
     */
    private function visits(): array
    {
        $today = today();
        $thisMonth = $today->copy()->startOfMonth();
        $cancelled = $this->cancelledPerDay();

        $oldest = collect([
            ControlSchedule::query()->where('status', ControlSchedule::STATUS_COMPLETED)->whereDate('tanggal_kontrol', '<=', $today)->min('tanggal_kontrol'),
            ...array_keys($cancelled),
        ])->filter()->min();
        $firstMonth = $oldest ? Carbon::parse($oldest)->startOfMonth() : $thisMonth->copy();
        $yearStart = $thisMonth->copy()->subMonths(11);

        $rows = $this->countPerDay([ControlSchedule::STATUS_COMPLETED], $firstMonth->min($yearStart), $today);
        $rows[ControlSchedule::STATUS_CANCELLED] = $cancelled;

        $bucket = fn (string $label, string $title, Carbon $from, Carbon $to): array => [
            'label' => $label,
            'title' => $title,
            'completed' => $this->sum($rows, ControlSchedule::STATUS_COMPLETED, $from, $to),
            'cancelled' => $this->sum($rows, ControlSchedule::STATUS_CANCELLED, $from, $to),
        ];

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i)->locale('id');
            $days[] = $bucket($day->translatedFormat('D j'), $day->translatedFormat('l, j M'), $day, $day);
        }

        $weeks = [];
        for ($i = self::WEEKS - 1; $i >= 0; $i--) {
            $to = $today->copy()->subWeeks($i)->locale('id');
            $from = $to->copy()->subDays(6);
            $label = $from->translatedFormat($from->isSameMonth($to) ? 'j' : 'j M').'–'.$to->translatedFormat('j M');
            $weeks[] = $bucket($label, $label, $from, $to);
        }

        $perMonth = function (Carbon $start) use ($bucket, $thisMonth): array {
            $buckets = [];
            for ($from = $start->copy()->locale('id'); $from->lte($thisMonth); $from = $from->copy()->addMonth()) {
                $buckets[] = $bucket($from->translatedFormat('M'), $from->translatedFormat('F Y'), $from, $from->copy()->endOfMonth());
            }

            return $buckets;
        };
        $year = $perMonth($yearStart);

        if ($firstMonth->gte($yearStart)) {
            $all = $perMonth($firstMonth);
        } else {
            $all = [];
            for ($y = $firstMonth->year; $y <= $today->year; $y++) {
                $from = Carbon::create($y);
                $all[] = $bucket((string) $y, "Tahun {$y}", $from, $from->copy()->endOfYear());
            }
        }

        return ['day' => [$days[6]], 'week' => $days, 'month' => $weeks, 'year' => $year, 'all' => $all];
    }

    /** @return array<string, int> tanggal => jumlah; yang lebih awal antara tanggal kontrol dan hari dibatalkan */
    private function cancelledPerDay(): array
    {
        return ControlSchedule::query()
            ->where('status', ControlSchedule::STATUS_CANCELLED)
            ->get(['tanggal_kontrol', 'updated_at'])
            ->countBy(function (ControlSchedule $schedule): string {
                $date = $schedule->tanggal_kontrol->toDateString();

                return min($date, $schedule->updated_at?->toDateString() ?? $date);
            })
            ->all();
    }

    /**
     * Jumlah jadwal per tanggal, dua belas minggu mulai Senin minggu ini. Hari yang sudah lewat bernilai null.
     * `month` hanya terisi pada tanggal 1, sebagai penanda pindah bulan.
     *
     * @return list<array{day: int, title: string, total: int|null, month: string|null, level: int}>
     */
    private function density(): array
    {
        $start = today()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->addDays(self::DENSITY_WEEKS * 7 - 1);
        $statuses = [ControlSchedule::STATUS_SCHEDULED, ControlSchedule::STATUS_COMPLETED];
        $rows = $this->countPerDay($statuses, today(), $end);

        $cells = [];
        for ($day = $start->copy()->locale('id'); $day->lte($end); $day = $day->copy()->addDay()) {
            $total = 0;
            foreach ($statuses as $status) {
                $total += $rows[$status][$day->toDateString()] ?? 0;
            }
            $cells[] = [
                'day' => $day->day,
                'title' => $day->translatedFormat('l, j M'),
                'total' => $day->lt(today()) ? null : $total,
                'month' => $day->day === 1 ? $day->translatedFormat('M') : null,
            ];
        }

        // Tingkat warna 0 sampai 4, dibandingkan dengan hari terpadat.
        $busiest = max(4, ...array_map(fn (array $cell): int => (int) $cell['total'], $cells));

        return array_map(fn (array $cell): array => $cell + ['level' => (int) ceil((int) $cell['total'] / $busiest * 4)], $cells);
    }

    /** @return list<array{name: string, total: int}> */
    private function services(): array
    {
        return ControlSchedule::query()->toBase()
            ->selectRaw('poli_layanan as name, count(*) as total')
            ->where('status', ControlSchedule::STATUS_COMPLETED)
            ->whereDate('tanggal_kontrol', '>', today()->subWeeks(self::WEEKS))
            ->whereDate('tanggal_kontrol', '<=', today())
            ->groupBy('poli_layanan')
            ->orderByDesc('total')
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(fn (object $row): array => ['name' => $row->name, 'total' => (int) $row->total])
            ->all();
    }

    /** @return array{total: int, completed: int} */
    private function today(): array
    {
        $rows = $this->countPerDay([ControlSchedule::STATUS_SCHEDULED, ControlSchedule::STATUS_COMPLETED], today(), today());
        $completed = array_sum($rows[ControlSchedule::STATUS_COMPLETED] ?? []);

        return ['total' => $completed + array_sum($rows[ControlSchedule::STATUS_SCHEDULED] ?? []), 'completed' => $completed];
    }

    /**
     * @param  list<string>  $statuses
     * @return array<string, array<string, int>> status => tanggal => jumlah
     */
    private function countPerDay(array $statuses, Carbon $from, Carbon $to): array
    {
        $rows = ControlSchedule::query()->toBase()
            ->selectRaw('tanggal_kontrol as day, status, count(*) as total')
            ->whereIn('status', $statuses)
            ->whereDate('tanggal_kontrol', '>=', $from)
            ->whereDate('tanggal_kontrol', '<=', $to)
            ->groupBy('tanggal_kontrol', 'status')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            // SQLite dapat menyimpan jam di belakang tanggal.
            $day = substr((string) $row->day, 0, 10);
            $result[$row->status][$day] = ($result[$row->status][$day] ?? 0) + (int) $row->total;
        }

        return $result;
    }

    /** @param  array<string, array<string, int>>  $rows */
    private function sum(array $rows, string $status, Carbon $from, Carbon $to): int
    {
        return array_sum(array_filter(
            $rows[$status] ?? [],
            fn (string $day): bool => $day >= $from->toDateString() && $day <= $to->toDateString(),
            ARRAY_FILTER_USE_KEY,
        ));
    }
}
