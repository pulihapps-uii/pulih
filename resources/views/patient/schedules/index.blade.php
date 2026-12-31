@extends('layouts.patient')

@section('title', 'Jadwal Kontrol')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $schedulesUrl = route('patient.schedules.index');
    $historyUrl = route('patient.history.index');

    $hasExplicitDateParam = request()->filled('date');
    $selectedCarbon = $selectedDate;
    $todayStr = today()->toDateString();
    $schedulesCollection = $schedules;

    $datesWithSchedules = $schedules->map(fn ($item) => $item->tanggal_kontrol->toDateString());

    $normalizedWeekDays = $weekDays->map(function (array $day) use ($selectedCarbon, $todayStr, $datesWithSchedules, $schedulesUrl): array {
        $date = $day['date'];
        $dateStr = $date->toDateString();

        return [
            'carbon' => $date,
            'date_str' => $dateStr,
            'day_short' => $date->copy()->locale('id')->translatedFormat('D'),
            'day_full' => $date->copy()->locale('id')->translatedFormat('l, d F Y'),
            'day_num' => $date->format('d'),
            'is_selected' => $dateStr === $selectedCarbon->toDateString(),
            'is_today' => $dateStr === $todayStr,
            'has_schedule' => $datesWithSchedules->contains($dateStr),
            'url' => $schedulesUrl.'?date='.$dateStr,
        ];
    });

    $activeDayItem = $normalizedWeekDays->firstWhere('is_selected', true);

    $firstWeekDay = $normalizedWeekDays->first()['carbon'];
    $lastWeekDay = $normalizedWeekDays->last()['carbon'];

    // Header Bulan & Tahun Tebal (mis. "Desember 2026")
    $monthYearHeading = $selectedCarbon->copy()->locale('id')->translatedFormat('F Y');

    if ($firstWeekDay->month === $lastWeekDay->month) {
        $weekRangeLabel = $firstWeekDay->format('d').' – '.$lastWeekDay->copy()->locale('id')->translatedFormat('d F Y');
    } else {
        $firstPattern = $firstWeekDay->year === $lastWeekDay->year ? 'd M' : 'd M Y';
        $weekRangeLabel = $firstWeekDay->copy()->locale('id')->translatedFormat($firstPattern)
            .' – '.$lastWeekDay->copy()->locale('id')->translatedFormat('d M Y');
    }

    $prevWeekUrl = $schedulesUrl.'?date='.$selectedCarbon->copy()->subWeek()->toDateString().'&week='.$firstWeekDay->copy()->subWeek()->toDateString();
    $nextWeekUrl = $schedulesUrl.'?date='.$selectedCarbon->copy()->addWeek()->toDateString().'&week='.$firstWeekDay->copy()->addWeek()->toDateString();
    $todayUrl = $schedulesUrl.'?date='.$todayStr;
    $allWeekUrl = $schedulesUrl.'?week='.$firstWeekDay->toDateString();

    $formatDate = static fn ($date, string $pattern = 'l, d F Y'): string => $date->copy()->locale('id')->translatedFormat($pattern);
    $formatTime = static fn (?string $time): string => $time ? $time.' WIB' : '-';
    $detailUrl = static fn ($item): string => route('patient.schedules.show', $item->id);
@endphp

@section('content')
    {{-- Header Halaman Jadwal Kontrol (Read-Only, TANPA tombol +) --}}
    <section class="mb-4" aria-labelledby="schedulePageHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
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
                <div class="pulih-calendar-head d-flex align-items-center justify-content-between gap-2 mb-3">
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
                                $poliName = $scheduleItem->poli_layanan ?? 'Kontrol Kesehatan';
                                $dateFormatted = $formatDate($scheduleItem->tanggal_kontrol ?? null, 'l, d F Y');
                                $timeFormatted = $formatTime($scheduleItem->waktu_kontrol ?? null);
                            @endphp
                            <a
                                href="{{ $detailUrl($scheduleItem) }}"
                                class="pulih-card pulih-schedule-float-card text-decoration-none"
                            >
                                <div class="d-flex align-items-start align-items-sm-center gap-3 min-w-0 flex-grow-1">
                                    <x-poli-icon :poli="$poliName" />

                                    {{-- Informasi Poli/Layanan, Tanggal, Jam & Catatan Singkat --}}
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <h3 class="pulih-schedule-card-title mb-0">{{ $poliName }}</h3>
                                            <x-status-chip :status="$status" />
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

                                {{-- Tampilan tombol saja, karena seluruh kartu sudah berupa tautan --}}
                                <span class="pulih-history-card-actions flex-shrink-0">
                                    <span class="btn-pulih-soft pulih-history-detail-btn">
                                        <span>Lihat Detail</span>
                                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                    </span>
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
