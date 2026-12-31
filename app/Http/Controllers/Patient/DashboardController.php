<?php

declare(strict_types=1);

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Concerns\ReadsSearchTerm;
use App\Http\Controllers\Concerns\RendersPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController
{
    use ReadsSearchTerm, RendersPage;

    private const FILTERS = ['semua', 'jadwal', 'riwayat'];

    public function __invoke(Request $request): View|JsonResponse
    {
        $patient = $request->user('patient');
        $search = $this->searchTerm($request);
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'semua';

        // Kartu sorotan selalu jadwal terdekat, tidak terpengaruh pencarian atau filter.
        $nextSchedule = $patient->controlSchedules()->upcoming()->first();

        $upcomingSchedules = $filter === 'riwayat'
            ? collect()
            : $patient->controlSchedules()->upcoming()->search($search)->get();

        $recentHistory = $filter === 'jadwal'
            ? collect()
            : $patient->controlSchedules()->history()->search($search)
                // Saat mencari, semua hasil ditampilkan.
                ->when($search === '', fn ($query) => $query->limit(5))
                ->get();

        return $this->page('patient.dashboard', compact(
            'patient', 'nextSchedule', 'upcomingSchedules', 'recentHistory', 'filter', 'search',
        ));
    }
}
