@extends('layouts.patient')

@section('title', 'Jadwal Kontrol')

@php
    use Illuminate\Contracts\Routing\UrlRoutable;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $schedulesUrl = Route::has('patient.schedules.index') ? route('patient.schedules.index') : url('/jadwal');
    $historyUrl = Route::has('patient.history.index') ? route('patient.history.index') : url('/riwayat');
    $hasShowRoute = Route::has('patient.schedules.show');

    $toCarbon = static function ($value): ?Carbon {
        if (empty($value)) {
            return null;
        }
        try {
            return $value instanceof \DateTimeInterface
                ? Carbon::instance($value)->copy()
                : Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    };

    $hasExplicitDateParam = request()->filled('date') || request()->filled('tanggal');
    $rawSelectedDate = $selectedDate ?? request()->query('date') ?? request()->query('tanggal');
    $selectedCarbon = $toCarbon($rawSelectedDate);

    // Tanggal referensi untuk menentukan minggu aktif (default hari ini)
    $rawWeekParam = request()->query('week');
    $referenceCarbon = $selectedCarbon
        ?? $toCarbon($rawWeekParam)
        ?? today();

    $selectedDateStr = $selectedCarbon?->toDateString();
    $todayStr = today()->toDateString();

    $schedulesCollection = collect($schedules ?? []);

    // Peta tanggal yang memiliki jadwal dari koleksi $schedules (serta $scheduledDates bila dikirim backend)
    $datesWithSchedules = [];
    foreach ($schedulesCollection as $item) {
        $itemDate = $toCarbon($item->tanggal_kontrol ?? null)?->toDateString();
        if ($itemDate) {
            $datesWithSchedules[$itemDate] = ($datesWithSchedules[$itemDate] ?? 0) + 1;
        }
    }
    if (! empty($scheduledDates) && is_iterable($scheduledDates)) {
        foreach ($scheduledDates as $d) {
            $dStr = $toCarbon($d)?->toDateString();
            if ($dStr) {
                $datesWithSchedules[$dStr] = max(1, $datesWithSchedules[$dStr] ?? 1);
            }
        }
    }

    $shortDayNames = [
        Carbon::MONDAY => 'Sen',
        Carbon::TUESDAY => 'Sel',
        Carbon::WEDNESDAY => 'Rab',
        Carbon::THURSDAY => 'Kam',
        Carbon::FRIDAY => 'Jum',
        Carbon::SATURDAY => 'Sab',
        Carbon::SUNDAY => 'Min',
    ];

    // Normalisasi $weekDays (mendukung array/Collection Carbon, array asosiatif/objek dari BE-3, atau fallback otomatis Senin-Minggu)
    $rawWeekDays = collect($weekDays ?? []);
    if ($rawWeekDays->isEmpty()) {
        $weekStart = $referenceCarbon->copy()->startOfWeek(Carbon::MONDAY);
        $rawWeekDays = collect(range(0, 6))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));
    }

    $normalizedWeekDays = $rawWeekDays->map(function ($rawDay) use (
        $toCarbon,
        $shortDayNames,
        $selectedDateStr,
        $todayStr,
        $datesWithSchedules,
        $schedulesUrl
    ): array {
        if ($rawDay instanceof \DateTimeInterface || is_string($rawDay)) {
            $dayCarbon = $toCarbon($rawDay) ?? today();
            $explicitSelected = null;
            $explicitToday = null;
            $explicitHasSchedule = null;
            $explicitUrl = null;
        } else {
            $dateCandidate = data_get($rawDay, 'date')
                ?? data_get($rawDay, 'tanggal')
                ?? data_get($rawDay, 'carbon')
                ?? data_get($rawDay, 'day');
            $dayCarbon = $toCarbon($dateCandidate) ?? today();

            $explicitSelected = data_get($rawDay, 'is_selected')
                ?? data_get($rawDay, 'is_active')
                ?? data_get($rawDay, 'active')
                ?? data_get($rawDay, 'selected');

            $explicitToday = data_get($rawDay, 'is_today') ?? data_get($rawDay, 'today');

            $countCandidate = data_get($rawDay, 'schedules_count') ?? data_get($rawDay, 'count');
            $boolCandidate = data_get($rawDay, 'has_schedule') ?? data_get($rawDay, 'has_schedules');

            if (is_bool($boolCandidate)) {
                $explicitHasSchedule = $boolCandidate;
            } elseif ($countCandidate !== null) {
                $explicitHasSchedule = ((int) $countCandidate) > 0;
            } else {
                $explicitHasSchedule = null;
            }

            $explicitUrl = data_get($rawDay, 'url');
        }

        $dateStr = $dayCarbon->toDateString();
        $isSelected = is_bool($explicitSelected)
            ? $explicitSelected
            : ($selectedDateStr !== null && $dateStr === $selectedDateStr);

        $isToday = is_bool($explicitToday) ? $explicitToday : ($dateStr === $todayStr);
        $hasSchedule = is_bool($explicitHasSchedule)
            ? $explicitHasSchedule
            : isset($datesWithSchedules[$dateStr]);

        return [
            'carbon' => $dayCarbon,
            'date_str' => $dateStr,
            'day_short' => $shortDayNames[$dayCarbon->dayOfWeek] ?? $dayCarbon->copy()->locale('id')->translatedFormat('D'),
            'day_full' => $dayCarbon->copy()->locale('id')->translatedFormat('l, d F Y'),
            'day_num' => $dayCarbon->format('d'),
            'is_selected' => $isSelected,
            'is_today' => $isToday,
            'has_schedule' => $hasSchedule,
            'url' => is_string($explicitUrl) && $explicitUrl !== '' ? $explicitUrl : ($schedulesUrl . '?date=' . $dateStr),
        ];
    })->values();

    // Pastikan selalu ada 1 kapsul tanggal aktif menonjol pada strip kalender mingguan (sesuai Layar 2 Referensi)
    if (! $normalizedWeekDays->contains('is_selected', true) && $normalizedWeekDays->isNotEmpty()) {
        $fallbackTarget = $selectedDateStr ?? $todayStr;
        $targetIndex = $normalizedWeekDays->search(fn (array $d) => $d['date_str'] === $fallbackTarget);
        if ($targetIndex === false) {
            $targetIndex = 0;
        }
        $normalizedWeekDays = $normalizedWeekDays->map(function (array $d, int $idx) use ($targetIndex): array {
            $d['is_selected'] = ($idx === $targetIndex);

            return $d;
        });
    }

    $activeDayItem = $normalizedWeekDays->firstWhere('is_selected', true) ?? $normalizedWeekDays->first();
    $headerReferenceCarbon = $activeDayItem['carbon'] ?? $referenceCarbon;

    $firstWeekDay = $normalizedWeekDays->first()['carbon'] ?? $referenceCarbon->copy()->startOfWeek(Carbon::MONDAY);
    $lastWeekDay = $normalizedWeekDays->last()['carbon'] ?? $referenceCarbon->copy()->endOfWeek(Carbon::SUNDAY);

    // Header Bulan & Tahun Tebal (mis. "Desember 2026")
    $monthYearHeading = $headerReferenceCarbon->copy()->locale('id')->translatedFormat('F Y');

    if ($firstWeekDay->month === $lastWeekDay->month) {
        $weekRangeLabel = $firstWeekDay->format('d') . ' – ' . $lastWeekDay->copy()->locale('id')->translatedFormat('d F Y');
    } elseif ($firstWeekDay->year === $lastWeekDay->year) {
        $weekRangeLabel = $firstWeekDay->copy()->locale('id')->translatedFormat('d M')
            . ' – '
            . $lastWeekDay->copy()->locale('id')->translatedFormat('d M Y');
    } else {
        $weekRangeLabel = $firstWeekDay->copy()->locale('id')->translatedFormat('d M Y')
            . ' – '
            . $lastWeekDay->copy()->locale('id')->translatedFormat('d M Y');
    }

    $prevWeekCarbon = $headerReferenceCarbon->copy()->subWeek();
    $nextWeekCarbon = $headerReferenceCarbon->copy()->addWeek();

    $prevWeekUrl = $schedulesUrl . '?date=' . $prevWeekCarbon->toDateString() . '&week=' . $firstWeekDay->copy()->subWeek()->toDateString();
    $nextWeekUrl = $schedulesUrl . '?date=' . $nextWeekCarbon->toDateString() . '&week=' . $firstWeekDay->copy()->addWeek()->toDateString();
    $todayUrl = $schedulesUrl . '?date=' . $todayStr;
    $allWeekUrl = $schedulesUrl . '?week=' . $firstWeekDay->toDateString();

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
@endphp

@section('content')
    {{-- Header Halaman Jadwal Kontrol (Read-Only, TANPA tombol +) --}}
    <section class="mb-4" aria-labelledby="schedulePageHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="pulih-pill-badge pulih-badge-indigo mb-2">
                    <i class="bi bi-calendar2-week-fill" aria-hidden="true"></i>
                    <span>Kalender Kunjungan Pasien</span>
                </span>
                <h1 id="schedulePageHeading" class="pulih-page-title mb-1">Jadwal Kontrol</h1>
                <p class="pulih-text-secondary mb-0">
                    Pilih tanggal pada kalender mingguan untuk melihat jadwal kunjungan kontrol Anda.
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if (($activeDayItem['date_str'] ?? '') !== $todayStr || $hasExplicitDateParam)
                    <a href="{{ $schedulesUrl }}" class="btn-pulih-soft pulih-link-pill">
                        <i class="bi bi-calendar-check" aria-hidden="true"></i>
                        <span>Semua Jadwal Aktif</span>
                    </a>
                @endif
                <a href="{{ $historyUrl }}" class="btn-pulih-soft pulih-link-pill">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>Lihat Riwayat</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         TATA LETAK RESPONSIF (PRD 10.3 & FE-3):
         - Mobile (< 992px): 1 Kolom Vertikal
         - Desktop (>= 992px): 2 Kolom (Kiri: Kalender Mingguan, Kanan: Daftar Kartu Jadwal)
         ================================================================== --}}
    <div class="row g-4 align-items-start">
        {{-- KOLOM KIRI: Header Bulan & Tahun + Strip Kalender Mingguan Biru-Indigo --}}
        <div class="col-12 col-lg-5">
            <section class="pulih-card-lg pulih-calendar-panel" aria-labelledby="calendarMonthHeading">
                {{-- Header Bulan & Tahun Tebal + Navigasi Minggu --}}
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 id="calendarMonthHeading" class="pulih-month-heading mb-0">
                            {{ $monthYearHeading }}
                        </h2>
                        <p class="pulih-week-range pulih-font-readable mb-0">
                            Minggu {{ $weekRangeLabel }}
                        </p>
                    </div>

                    <div class="d-flex align-items-center gap-2" role="group" aria-label="Navigasi minggu kalender">
                        <a
                            href="{{ $prevWeekUrl }}"
                            class="pulih-week-nav-btn"
                            aria-label="Minggu sebelumnya"
                            title="Minggu sebelumnya"
                        >
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ $todayUrl }}"
                            class="pulih-week-today-btn {{ ($activeDayItem['date_str'] ?? '') === $todayStr ? 'is-today-active' : '' }}"
                            aria-label="Kembali ke hari ini"
                        >
                            Hari Ini
                        </a>

                        <a
                            href="{{ $nextWeekUrl }}"
                            class="pulih-week-nav-btn"
                            aria-label="Minggu berikutnya"
                            title="Minggu berikutnya"
                        >
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                {{-- Strip Kalender Mingguan dalam Kontainer Pill Biru-Indigo (#4F46E5 -> #3B82F6) --}}
                <nav class="pulih-week-strip" aria-label="Strip kalender mingguan">
                    @foreach ($normalizedWeekDays as $day)
                        <a
                            href="{{ $day['url'] }}"
                            class="pulih-week-day {{ $day['is_selected'] ? 'is-active' : '' }} {{ $day['is_today'] ? 'is-today' : '' }}"
                            aria-label="{{ $day['day_full'] }}{{ $day['has_schedule'] ? ' — Memiliki jadwal kontrol' : '' }}"
                            @if ($day['is_selected']) aria-current="date" @endif
                        >
                            <span class="pulih-week-day-name">{{ $day['day_short'] }}</span>
                            <span class="pulih-week-day-number pulih-font-readable">{{ $day['day_num'] }}</span>
                            <span
                                class="pulih-week-dot {{ $day['has_schedule'] ? 'is-visible' : '' }}"
                                aria-hidden="true"
                            ></span>
                        </a>
                    @endforeach
                </nav>

                {{-- Kalender ringkas di atas; kalender sebulan penuh dibuka lewat tombol --}}
                @php
                    $monthAnchor = \Illuminate\Support\Carbon::parse($selectedDate ?? now())->startOfMonth();
                    $monthDates = collect($monthDates ?? []);
                    $selectedString = \Illuminate\Support\Carbon::parse($selectedDate ?? now())->toDateString();
                @endphp
                <button type="button" class="btn-pulih-soft w-100 mt-3" data-bs-toggle="collapse"
                    data-bs-target="#fullMonth" aria-expanded="false" aria-controls="fullMonth">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    <span>Kalender lengkap {{ $monthAnchor->locale('id')->translatedFormat('F Y') }}</span>
                </button>
                <div class="collapse" id="fullMonth">
                    <div class="pulih-month-grid mt-3">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $head)
                            <span class="is-head">{{ $head }}</span>
                        @endforeach
                        @for ($blank = 1; $blank < $monthAnchor->dayOfWeekIso; $blank++)
                            <span></span>
                        @endfor
                        @for ($number = 1; $number <= $monthAnchor->daysInMonth; $number++)
                            @php $iso = $monthAnchor->copy()->day($number)->toDateString(); @endphp
                            <a href="{{ $schedulesUrl }}?date={{ $iso }}"
                                class="{{ $monthDates->contains($iso) ? 'has-schedule' : '' }} {{ $iso === $selectedString ? 'is-selected' : '' }}"
                                @if ($monthDates->contains($iso)) aria-label="Tanggal {{ $number }}, ada jadwal kontrol" @endif
                            >{{ $number }}</a>
                        @endfor
                    </div>
                </div>

                {{-- Keterangan Legenda Indikator & Aksi Lihat Minggu Ini --}}
                <div class="pulih-calendar-legend mt-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="pulih-legend-dot" aria-hidden="true"></span>
                        <span>Titik menandakan tanggal dengan jadwal kontrol</span>
                    </div>

                    @if ($hasExplicitDateParam)
                        <a href="{{ $allWeekUrl }}" class="pulih-calendar-reset-link">
                            Lihat satu minggu penuh
                        </a>
                    @endif
                </div>

                {{-- Info Ringkas Read-Only pada Panel Kiri Desktop --}}
                <div class="pulih-calendar-note d-none d-lg-flex mt-3">
                    <i class="bi bi-envelope-check-fill flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div>
                        Jadwal kontrol dicatat oleh petugas administrasi faskes. Pengingat resmi dikirimkan langsung ke email Anda sebelum hari kunjungan.
                    </div>
                </div>
            </section>
        </div>

        {{-- KOLOM KANAN: Daftar Kartu Jadwal Kontrol Putih Mengambang --}}
        <div class="col-12 col-lg-7">
            <section aria-labelledby="scheduleListHeading">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 id="scheduleListHeading" class="h4 fw-bold mb-0">
                            @if ($hasExplicitDateParam && $selectedCarbon)
                                Jadwal {{ $selectedCarbon->copy()->locale('id')->translatedFormat('l, d F Y') }}
                            @else
                                Daftar Jadwal Kontrol Mendatang
                            @endif
                        </h2>
                        <p class="pulih-section-subtitle pulih-text-secondary mb-0">
                            Ketuk kartu jadwal untuk melihat rincian layanan dan catatan persiapan
                        </p>
                    </div>

                    <span class="pulih-pill-badge pulih-badge-indigo pulih-font-readable">
                        {{ $schedulesCollection->count() }} Jadwal
                    </span>
                </div>

                @if ($schedulesCollection->isNotEmpty())
                    <div class="d-flex flex-column gap-3">
                        @foreach ($schedulesCollection as $scheduleItem)
                            @php
                                $status = (string) ($scheduleItem->status ?? 'scheduled');
                                $isCompleted = $status === 'completed';
                                $isCancelled = $status === 'cancelled';
                                $usePinkAccent = $loop->even || $isCompleted;
                                $poliName = $scheduleItem->poli_layanan ?? 'Kontrol Kesehatan';
                                $dateFormatted = $formatDate($scheduleItem->tanggal_kontrol ?? null, 'l, d F Y');
                                $timeFormatted = $formatTime($scheduleItem->waktu_kontrol ?? null);
                            @endphp
                            <a
                                href="{{ $detailUrl($scheduleItem) }}"
                                class="pulih-card pulih-schedule-float-card text-decoration-none"
                            >
                                <div class="d-flex align-items-start align-items-sm-center gap-3 min-w-0 flex-grow-1">
                                    {{-- Badge Ikon di Sisi Kiri --}}
                                    <span
                                        class="pulih-icon-badge pulih-schedule-card-icon {{ $usePinkAccent ? 'pulih-icon-badge--pink' : 'pulih-icon-badge--indigo' }}"
                                        aria-hidden="true"
                                    >
                                        <i class="bi {{ $isCompleted ? 'bi-clipboard2-check-fill' : 'bi-heart-pulse-fill' }}"></i>
                                    </span>

                                    {{-- Informasi Poli/Layanan, Tanggal, Jam & Catatan Singkat --}}
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <h3 class="pulih-schedule-card-title mb-0">{{ $poliName }}</h3>
                                            @if ($isCompleted)
                                                <span class="pulih-status-chip pulih-badge-success">Selesai</span>
                                            @elseif ($isCancelled)
                                                <span class="pulih-status-chip pulih-badge-danger">Dibatalkan</span>
                                            @else
                                                <span class="pulih-status-chip pulih-badge-indigo">Terjadwal</span>
                                            @endif
                                        </div>

                                        <div class="pulih-activity-meta pulih-font-readable">
                                            <span class="pulih-activity-meta-item">
                                                <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                                <span>{{ $dateFormatted }}</span>
                                            </span>
                                            <span class="pulih-schedule-time-pill">
                                                <i class="bi bi-clock-fill" aria-hidden="true"></i>
                                                <span>{{ $timeFormatted }}</span>
                                            </span>
                                        </div>

                                        @if (! empty($scheduleItem->catatan))
                                            <p class="pulih-schedule-card-note mb-0 mt-2">
                                                {{ Str::limit($scheduleItem->catatan, 110) }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                {{-- Indikator Detail di Sisi Kanan --}}
                                <span class="pulih-activity-action flex-shrink-0 align-self-center">
                                    <span class="d-none d-sm-inline">Detail</span>
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="pulih-card p-4 p-lg-5 text-center">
                        <div class="pulih-icon-badge pulih-icon-badge--indigo mx-auto mb-3">
                            <i class="bi bi-calendar2-x" aria-hidden="true"></i>
                        </div>
                        <h3 class="h5 fw-bold mb-2">
                            @if ($hasExplicitDateParam && $selectedCarbon)
                                Tidak ada jadwal pada {{ $selectedCarbon->copy()->locale('id')->translatedFormat('d F Y') }}
                            @else
                                Belum ada jadwal kontrol pada periode ini
                            @endif
                        </h3>
                        <p class="pulih-text-secondary mb-3">
                            @if ($hasExplicitDateParam)
                                Silakan pilih tanggal lain yang bertanda titik pada kalender mingguan, atau tampilkan seluruh jadwal kontrol aktif Anda.
                            @else
                                Jadwal kontrol mendatang akan muncul di halaman ini segera setelah dicatat oleh petugas administrasi.
                            @endif
                        </p>
                        @if ($hasExplicitDateParam || request()->filled('week'))
                            <a href="{{ $schedulesUrl }}" class="btn-pulih-primary">
                                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                                <span>Tampilkan Semua Jadwal Aktif</span>
                            </a>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
