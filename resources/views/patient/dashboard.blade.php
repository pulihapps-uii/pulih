@extends('layouts.patient')

@section('title', 'Beranda Pasien')

@php
    use Illuminate\Contracts\Routing\UrlRoutable;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $resolvedPatient = $patient ?? null;
    if (! $resolvedPatient && config('auth.guards.patient')) {
        $resolvedPatient = auth('patient')->user();
    }
    if (! $resolvedPatient) {
        $resolvedPatient = auth()->user();
    }

    $patient = $resolvedPatient;
    $patientDisplayName = trim((string) ($patient?->nama_lengkap ?? $patient?->name ?? 'Pasien PULIH'));
    if ($patientDisplayName === '') {
        $patientDisplayName = 'Pasien PULIH';
    }
    $patientEmail = $patient?->email ?? null;

    // Normalisasi filter agar kompatibel dengan nilai status DB ('scheduled'/'completed') maupun istilah UI ('jadwal'/'riwayat')
    $rawFilter = strtolower(trim((string) (
        (isset($filter) && $filter !== '' && $filter !== 'all')
            ? $filter
            : request()->query('filter', $filter ?? 'all')
    )));

    $activeFilter = match ($rawFilter) {
        'scheduled', 'jadwal', 'upcoming' => 'scheduled',
        'completed', 'riwayat', 'history' => 'completed',
        default => 'all',
    };

    $searchQuery = trim((string) ($search ?? request()->query('search', '')));

    $dashboardUrl = Route::has('patient.dashboard') ? route('patient.dashboard') : url('/');
    $schedulesUrl = Route::has('patient.schedules.index') ? route('patient.schedules.index') : url('/jadwal');
    $historyUrl = Route::has('patient.history.index') ? route('patient.history.index') : url('/riwayat');
    $hasShowRoute = Route::has('patient.schedules.show');

    $toCarbon = static function ($dateValue): ?Carbon {
        if (empty($dateValue)) {
            return null;
        }
        try {
            return $dateValue instanceof \DateTimeInterface
                ? Carbon::instance($dateValue)->copy()
                : Carbon::parse((string) $dateValue);
        } catch (\Throwable) {
            return null;
        }
    };

    $formatDate = static function ($dateValue, string $pattern = 'l, d F Y') use ($toCarbon): string {
        $parsed = $toCarbon($dateValue);
        if (! $parsed) {
            return empty($dateValue) ? '-' : (string) $dateValue;
        }

        return $parsed->locale('id')->translatedFormat($pattern);
    };

    $formatTime = static function ($timeValue): string {
        if (empty($timeValue)) {
            return '-';
        }
        $raw = trim((string) $timeValue);
        if (str_ends_with(strtoupper($raw), 'WIB')) {
            return $raw;
        }
        try {
            return Carbon::parse($raw)->format('H:i') . ' WIB';
        } catch (\Throwable) {
            return $raw . ' WIB';
        }
    };

    $relativeDayLabel = static function ($dateValue) use ($toCarbon): ?string {
        $parsed = $toCarbon($dateValue);
        if (! $parsed) {
            return null;
        }
        $diffDays = (int) today()->diffInDays($parsed->copy()->startOfDay(), false);
        if ($diffDays === 0) {
            return 'Hari Ini';
        }
        if ($diffDays === 1) {
            return 'Besok';
        }
        if ($diffDays > 1 && $diffDays <= 30) {
            return $diffDays . ' Hari Lagi';
        }

        return null;
    };

    $detailUrl = static function ($item) use ($hasShowRoute): string {
        if (empty($item?->id)) {
            return '#';
        }
        if ($hasShowRoute) {
            $param = $item instanceof UrlRoutable ? $item : $item->id;

            return route('patient.schedules.show', $param);
        }

        return url('/kontrol/' . $item->id);
    };

    $upcomingCollection = collect($upcomingSchedules ?? []);

    // Gabungkan $nextSchedule hanya bila tidak sedang melakukan pencarian yang sudah difilter kosong oleh server
    if (! empty($nextSchedule)) {
        $alreadyPresent = $upcomingCollection->contains(
            fn ($row) => isset($row->id, $nextSchedule->id) && (string) $row->id === (string) $nextSchedule->id
        );
        if (! $alreadyPresent && ($searchQuery === '' || ! isset($upcomingSchedules))) {
            $upcomingCollection = collect([$nextSchedule])->merge($upcomingCollection);
        }
    }

    $historyCollection = collect($recentHistory ?? []);

    // Fallback pencarian ringan apabila view diuji secara mandiri tanpa pemfilteran query dari controller
    if (! isset($search) && $searchQuery !== '') {
        $needle = Str::lower($searchQuery);
        $matchesQuery = static function ($item) use ($needle, $formatDate): bool {
            $haystack = Str::lower(implode(' ', [
                (string) ($item->poli_layanan ?? ''),
                (string) ($item->catatan ?? ''),
                $formatDate($item->tanggal_kontrol ?? null, 'l, d F Y'),
            ]));

            return str_contains($haystack, $needle);
        };

        $upcomingCollection = $upcomingCollection->filter($matchesQuery)->values();
        $historyCollection = $historyCollection->filter($matchesQuery)->values();
    }

    $highlightSchedules = $upcomingCollection->take(3)->values();
    $highlightCount = $highlightSchedules->count();

    $highlightGridModifier = match (true) {
        $highlightCount >= 3 => 'pulih-highlight-grid--3',
        $highlightCount === 2 => 'pulih-highlight-grid--2',
        default => 'pulih-highlight-grid--single',
    };

    $sortKeyFor = static function ($item) use ($toCarbon): string {
        $datePart = $toCarbon($item->tanggal_kontrol ?? null)?->format('Y-m-d') ?? '0000-00-00';
        $timePart = ! empty($item->waktu_kontrol) ? substr((string) $item->waktu_kontrol, 0, 5) : '00:00';

        return $datePart . ' ' . $timePart;
    };

    if ($activeFilter === 'scheduled') {
        $combinedRecent = $upcomingCollection->values();
    } elseif ($activeFilter === 'completed') {
        $combinedRecent = $historyCollection->values();
    } else {
        $combinedRecent = $upcomingCollection
            ->merge($historyCollection)
            ->unique(fn ($item) => $item->id ?? spl_object_id($item))
            ->sortByDesc($sortKeyFor)
            ->values();
    }

    $buildFilterUrl = static function (string $targetFilter) use ($dashboardUrl, $searchQuery): string {
        $params = [];
        if ($targetFilter !== 'all') {
            $params['filter'] = $targetFilter;
        }
        if ($searchQuery !== '') {
            $params['search'] = $searchQuery;
        }

        return empty($params) ? $dashboardUrl : ($dashboardUrl . '?' . http_build_query($params));
    };
@endphp

@section('content')
    @php
        $next = $upcomingCollection->first();
        $after = $upcomingCollection->skip(1)->first();
        $nextRelative = $next ? $relativeDayLabel($next->tanggal_kontrol ?? null) : null;
        // Saat mencari, tampilkan semua yang cocok. Selain itu cukup 3 riwayat terbaru.
        $historyRows = $searchQuery === '' ? $historyCollection->take(3) : $historyCollection;
        $iconFor = static fn ($poli) => Str::contains(Str::lower((string) $poli), ['tensi', 'jantung'])
            ? ['bi-heart-pulse', 'pulih-tile--aksen']
            : ['bi-hospital', ''];
    @endphp

    <section class="row align-items-center g-3 mb-4" aria-labelledby="patientGreetingHeading">
        <div class="col-12 col-lg-7">
            <h1 id="patientGreetingHeading" class="pulih-page-title mb-1">Halo, {{ $patient->nama_lengkap ?? $patientDisplayName }}!</h1>
            <p class="pulih-text-secondary mb-0">
                @if ($next)
                    Jadwal kontrol Anda {{ $nextRelative ? Str::lower($nextRelative) : 'sudah tercatat' }}.
                @else
                    Belum ada jadwal kontrol mendatang.
                @endif
            </p>
        </div>
        <div class="col-12 col-lg-5">
            <form method="GET" action="{{ $dashboardUrl }}" role="search">
                <div class="pulih-search-box">
                    <span class="pulih-search-icon" aria-hidden="true"><i class="bi bi-search"></i></span>
                    <input type="search" name="search" value="{{ $searchQuery }}" class="form-control pulih-search-input"
                        placeholder="Cari jadwal atau riwayat" aria-label="Cari jadwal atau riwayat kontrol">
                    @if ($searchQuery !== '')
                        <a href="{{ $dashboardUrl }}" class="pulih-search-clear" aria-label="Hapus pencarian"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
                    @endif
                    <button type="submit" class="btn-pulih-primary pulih-search-submit">Cari</button>
                </div>
            </form>
        </div>
    </section>

    @if ($next)
        <section class="pulih-next-grid mb-4 {{ $after ? 'has-side' : '' }}" aria-label="Jadwal kontrol terdekat">
            <div class="pulih-card-gradient pulih-next-card">
                <div class="pulih-next-date">
                    <span>{{ $formatDate($next->tanggal_kontrol, 'l') }}</span>
                    <strong>{{ $formatDate($next->tanggal_kontrol, 'j') }}</strong>
                    <span>{{ $formatDate($next->tanggal_kontrol, 'F') }}</span>
                </div>
                <div class="min-w-0">
                    <div class="small fw-semibold mb-1">Jadwal terdekat{{ $nextRelative ? ', '.Str::lower($nextRelative) : '' }}</div>
                    <h3 class="mb-2">{{ $next->poli_layanan }}</h3>
                    <div class="fw-bold mb-2"><i class="bi bi-clock me-1" aria-hidden="true"></i>Pukul {{ $formatTime($next->waktu_kontrol) }}</div>
                    @if (! empty($next->catatan))
                        <p class="small mb-2">{{ Str::limit($next->catatan, 110) }}</p>
                    @endif
                    <a href="{{ $detailUrl($next) }}" class="btn-next">Lihat Detail</a>
                </div>
            </div>

            @if ($after)
                <a href="{{ $detailUrl($after) }}" class="pulih-card pulih-side-card">
                    <div class="d-flex gap-3">
                        <span class="pulih-tile {{ $iconFor($after->poli_layanan)[1] }}" aria-hidden="true"><i class="bi {{ $iconFor($after->poli_layanan)[0] }}"></i></span>
                        <div>
                            <div class="small pulih-text-secondary">Jadwal setelahnya</div>
                            <div class="fw-bold">{{ $after->poli_layanan }}</div>
                        </div>
                    </div>
                    <div class="pulih-side-meta small fw-semibold">
                        <div><i class="bi bi-calendar3 me-2" aria-hidden="true"></i>{{ $formatDate($after->tanggal_kontrol, 'l, j F Y') }}</div>
                        <div><i class="bi bi-clock me-2" aria-hidden="true"></i>Pukul {{ $formatTime($after->waktu_kontrol) }}</div>
                    </div>
                </a>
            @endif
        </section>
    @else
        <div class="pulih-card p-4 text-center mb-4">
            <span class="pulih-tile mb-3" aria-hidden="true"><i class="bi bi-calendar2-heart"></i></span>
            <h2 class="h5 fw-bold mb-1">Belum ada jadwal kontrol mendatang</h2>
            <p class="pulih-text-secondary mb-0">
                @if ($searchQuery !== '')
                    Tidak ada jadwal yang cocok dengan "{{ $searchQuery }}".
                @else
                    Jadwal berikutnya akan tampil di sini setelah dicatat oleh petugas.
                @endif
            </p>
        </div>
    @endif

    {{-- Jadwal mendatang lain yang cocok dengan pencarian --}}
    @if ($searchQuery !== '' && $upcomingCollection->count() > 2)
        <section class="d-flex flex-column gap-3 mb-4" aria-label="Jadwal mendatang lainnya">
            @foreach ($upcomingCollection->skip(2) as $item)
                <a href="{{ $detailUrl($item) }}" class="pulih-history-row">
                    <span class="pulih-tile {{ $iconFor($item->poli_layanan)[1] }}" aria-hidden="true"><i class="bi {{ $iconFor($item->poli_layanan)[0] }}"></i></span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-bold">{{ $item->poli_layanan }}</span>
                        <span class="d-block small pulih-text-secondary">{{ $formatDate($item->tanggal_kontrol, 'l, j F Y') }}</span>
                    </span>
                    <span class="pulih-status-chip pulih-badge-indigo">Terjadwal</span>
                </a>
            @endforeach
        </section>
    @endif

    <section class="mb-4" aria-labelledby="recentActivityHeading">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <h2 id="recentActivityHeading" class="h4 fw-bold mb-0">Riwayat Terbaru</h2>
            <a href="{{ $historyUrl }}" class="fw-bold text-decoration-none">Lihat Semua</a>
        </div>

        <div class="d-flex flex-column gap-3">
            @forelse ($historyRows as $item)
                <a href="{{ $detailUrl($item) }}" class="pulih-history-row">
                    <span class="pulih-tile {{ $iconFor($item->poli_layanan)[1] }}" aria-hidden="true"><i class="bi {{ $iconFor($item->poli_layanan)[0] }}"></i></span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-bold">{{ $item->poli_layanan }}</span>
                        <span class="d-block small pulih-text-secondary">{{ $formatDate($item->tanggal_kontrol, 'l, j F Y') }}</span>
                    </span>
                    @if (! empty($item->catatan))
                        <span class="d-none d-lg-block small pulih-text-secondary text-truncate col-5">{{ $item->catatan }}</span>
                    @endif
                    <span class="pulih-status-chip pulih-badge-indigo">Selesai</span>
                    <i class="bi bi-chevron-right pulih-text-secondary" aria-hidden="true"></i>
                </a>
            @empty
                <div class="pulih-card p-4 text-center pulih-text-secondary">
                    {{ $searchQuery !== '' ? 'Tidak ada riwayat yang cocok dengan "'.$searchQuery.'".' : 'Riwayat kontrol yang sudah selesai akan muncul di sini.' }}
                </div>
            @endforelse
        </div>
    </section>
@endsection
