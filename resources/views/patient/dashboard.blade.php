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
    {{-- ==================================================================
         1. HEADER SAPAAN PERSONAL, SEARCH BAR ROUNDED & FILTER PILL
         (Adaptasi Responsif Layar 1 Referensi untuk Website)
         ================================================================== --}}
    <section class="pulih-hero-header mb-4" aria-labelledby="patientGreetingHeading">
        <div class="row align-items-lg-end g-3 g-lg-4">
            <div class="col-12 col-lg-7">
                <span class="pulih-pill-badge pulih-badge-indigo mb-2">
                    <i class="bi bi-heart-pulse-fill" aria-hidden="true"></i>
                    <span>Ringkasan Kontrol Pasien</span>
                </span>
                <h1 id="patientGreetingHeading" class="pulih-greeting-title mb-1">
                    Halo, {{ $patient->nama_lengkap ?? $patientDisplayName }}!
                </h1>
                <p class="pulih-greeting-subtitle pulih-text-secondary mb-0">
                    Semoga Anda senantiasa sehat. Berikut jadwal kontrol terdekat dan riwayat kunjungan Anda.
                </p>
            </div>

            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ $dashboardUrl }}" role="search" aria-label="Cari jadwal atau riwayat kontrol">
                    @if ($activeFilter !== 'all')
                        <input type="hidden" name="filter" value="{{ $activeFilter }}">
                    @endif
                    <div class="pulih-search-box">
                        <span class="pulih-search-icon" aria-hidden="true">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $searchQuery }}"
                            class="form-control pulih-search-input"
                            placeholder="Cari jadwal atau riwayat kontrol..."
                            aria-label="Cari jadwal atau riwayat kontrol"
                        >
                        @if ($searchQuery !== '')
                            <a
                                href="{{ $buildFilterUrl($activeFilter) === $dashboardUrl ? $dashboardUrl : ($activeFilter !== 'all' ? $dashboardUrl . '?filter=' . urlencode($activeFilter) : $dashboardUrl) }}"
                                class="pulih-search-clear"
                                aria-label="Hapus kata kunci pencarian"
                                title="Hapus pencarian"
                            >
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </a>
                        @endif
                        <button type="submit" class="btn-pulih-primary pulih-search-submit">
                            Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Filter Pill Horizontal: • Semua | Jadwal Kontrol | Riwayat Kontrol --}}
        <nav class="pulih-filter-pills mt-3 pt-1" aria-label="Filter kategori jadwal dan riwayat">
            <a
                href="{{ $buildFilterUrl('all') }}"
                class="pulih-filter-pill {{ $activeFilter === 'all' ? 'is-active' : '' }}"
                @if ($activeFilter === 'all') aria-current="page" @endif
            >
                <span class="pulih-filter-dot" aria-hidden="true"></span>
                <span>Semua</span>
            </a>

            <a
                href="{{ $buildFilterUrl('scheduled') }}"
                class="pulih-filter-pill {{ $activeFilter === 'scheduled' ? 'is-active' : '' }}"
                @if ($activeFilter === 'scheduled') aria-current="page" @endif
            >
                <span class="pulih-filter-dot" aria-hidden="true"></span>
                <span>Jadwal Kontrol</span>
            </a>

            <a
                href="{{ $buildFilterUrl('completed') }}"
                class="pulih-filter-pill {{ $activeFilter === 'completed' ? 'is-active' : '' }}"
                @if ($activeFilter === 'completed') aria-current="page" @endif
            >
                <span class="pulih-filter-dot" aria-hidden="true"></span>
                <span>Riwayat Kontrol</span>
            </a>
        </nav>
    </section>

    {{-- ==================================================================
         2. KARTU SOROTAN JADWAL TERDEKAT (GRADIEN #4F46E5 -> #3B82F6)
         - Mobile: tersusun / swipe horizontal rapi dengan indikator slide
         - Desktop: tampil dalam grid 2-3 kolom yang proporsional
         ================================================================== --}}
    @if ($activeFilter !== 'completed')
        <section class="mb-4 mb-lg-5" aria-labelledby="upcomingHighlightHeading">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 id="upcomingHighlightHeading" class="h4 fw-bold mb-0">Jadwal Kontrol Terdekat</h2>
                    <p class="pulih-section-subtitle pulih-text-secondary mb-0">
                        Pilih kartu untuk melihat detail jadwal dan catatan persiapan
                    </p>
                </div>
                <a href="{{ $schedulesUrl }}" class="btn-pulih-soft pulih-link-pill">
                    <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                    <span>Lihat Kalender</span>
                </a>
            </div>

            @if ($highlightSchedules->isNotEmpty())
                <div
                    class="pulih-highlight-grid {{ $highlightGridModifier }}"
                    @if ($highlightCount > 1) data-pulih-highlight-track @endif
                >
                    @foreach ($highlightSchedules as $index => $scheduleItem)
                        @php
                            $isNearest = $index === 0;
                            $poliName = $scheduleItem->poli_layanan ?? 'Kontrol Kesehatan';
                            $dayName = $formatDate($scheduleItem->tanggal_kontrol ?? null, 'l');
                            $shortDate = $formatDate($scheduleItem->tanggal_kontrol ?? null, 'd F Y');
                            $timeLabel = $formatTime($scheduleItem->waktu_kontrol ?? null);
                            $relativeBadge = $relativeDayLabel($scheduleItem->tanggal_kontrol ?? null);
                        @endphp
                        <a
                            href="{{ $detailUrl($scheduleItem) }}"
                            class="pulih-card-gradient pulih-highlight-card text-decoration-none"
                            data-pulih-highlight-slide="{{ $index }}"
                        >
                            <div class="pulih-highlight-card-inner">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="pulih-highlight-icon" aria-hidden="true">
                                            <i class="bi {{ $isNearest ? 'bi-calendar2-heart-fill' : 'bi-calendar2-check-fill' }}"></i>
                                        </span>
                                        <span class="pulih-highlight-badge">
                                            {{ $isNearest ? 'Jadwal Terdekat' : 'Jadwal Berikutnya' }}
                                        </span>
                                        @if ($relativeBadge)
                                            <span class="pulih-highlight-countdown">{{ $relativeBadge }}</span>
                                        @endif
                                    </div>

                                    <span class="pulih-highlight-arrow" aria-hidden="true">
                                        <i class="bi bi-arrow-up-right"></i>
                                    </span>
                                </div>

                                <h3 class="pulih-highlight-title mb-2">{{ $poliName }}</h3>

                                <p class="pulih-highlight-note mb-3">
                                    @if (! empty($scheduleItem->catatan))
                                        {{ Str::limit($scheduleItem->catatan, 84) }}
                                    @else
                                        Mohon hadir 15 menit lebih awal dan membawa kartu identitas serta buku kontrol.
                                    @endif
                                </p>

                                <div class="pulih-highlight-meta mt-auto">
                                    <div class="pulih-highlight-meta-item">
                                        <i class="bi bi-calendar-event-fill" aria-hidden="true"></i>
                                        <span class="pulih-font-readable">{{ $dayName }}, {{ $shortDate }}</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="pulih-highlight-meta-item">
                                            <i class="bi bi-clock-fill" aria-hidden="true"></i>
                                            <span class="pulih-font-readable">{{ $timeLabel }}</span>
                                        </div>
                                        <span class="pulih-highlight-cta">
                                            Detail <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach

                    {{-- Kartu Pendamping Ringkasan pada Layar Tablet/Desktop bila hanya ada 1 jadwal terdekat, agar grid 2 kolom tetap seimbang --}}
                    @if ($highlightCount === 1)
                        <div class="pulih-card pulih-companion-card d-none d-md-flex">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <span class="pulih-pill-badge pulih-badge-indigo">
                                    <i class="bi bi-clipboard2-pulse-fill" aria-hidden="true"></i>
                                    <span>Ringkasan Kunjungan</span>
                                </span>
                                <span class="pulih-icon-badge pulih-icon-badge--pink pulih-icon-badge--sm" aria-hidden="true">
                                    <i class="bi bi-heart-fill"></i>
                                </span>
                            </div>

                            <h3 class="h5 fw-bold pulih-text-primary mb-2">Persiapan Kontrol Rutin</h3>
                            <p class="pulih-text-secondary mb-3">
                                Pastikan membawa kartu identitas, buku kontrol, dan catatan obat rutin Anda saat datang ke fasilitas kesehatan.
                            </p>

                            <div class="pulih-companion-stats mt-auto">
                                <div class="pulih-companion-stat">
                                    <span class="pulih-companion-stat-value pulih-font-readable">{{ $upcomingCollection->count() }}</span>
                                    <span class="pulih-companion-stat-label">Jadwal Aktif</span>
                                </div>
                                <div class="pulih-companion-stat">
                                    <span class="pulih-companion-stat-value pulih-font-readable">{{ $historyCollection->count() }}</span>
                                    <span class="pulih-companion-stat-label">Riwayat Selesai</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Indikator Pill Carousel Mobile (seperti titik/pill di bawah kartu sorotan Layar 1 Referensi) --}}
                @if ($highlightCount > 1)
                    <div class="pulih-carousel-dots d-flex d-md-none mt-2" data-pulih-highlight-dots aria-hidden="true">
                        @foreach ($highlightSchedules as $index => $unusedSlide)
                            <button
                                type="button"
                                class="pulih-carousel-dot {{ $index === 0 ? 'is-active' : '' }}"
                                data-pulih-dot-index="{{ $index }}"
                                tabindex="-1"
                            ></button>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="pulih-card p-4 p-lg-5 text-center">
                    <div class="pulih-icon-badge pulih-icon-badge--indigo mx-auto mb-3">
                        <i class="bi bi-calendar2-heart" aria-hidden="true"></i>
                    </div>
                    <h3 class="h5 fw-bold mb-1">Belum ada jadwal kontrol mendatang</h3>
                    <p class="pulih-text-secondary mb-0">
                        @if ($searchQuery !== '')
                            Tidak ditemukan jadwal kontrol yang cocok dengan kata kunci <strong>"{{ $searchQuery }}"</strong>.
                        @else
                            Jadwal kontrol berikutnya akan tampil di sini setelah dicatat oleh petugas administrasi faskes.
                        @endif
                    </p>
                </div>
            @endif
        </section>
    @endif

    {{-- ==================================================================
         3. DAFTAR RIWAYAT & JADWAL TERBARU (KARTU LEMBUT #F1F5FF / #FFFFFF)
         - Badge ikon di kiri (Soft Indigo / Soft Blush Pink)
         - Nama poli + tanggal/jam di tengah
         - Tautan ke detail route('patient.schedules.show', ...) di kanan
         ================================================================== --}}
    <section class="mb-4" aria-labelledby="recentActivityHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 id="recentActivityHeading" class="h4 fw-bold mb-0">
                    @if ($activeFilter === 'scheduled')
                        Daftar Jadwal Kontrol
                    @elseif ($activeFilter === 'completed')
                        Riwayat Kontrol Terbaru
                    @else
                        Riwayat &amp; Jadwal Terbaru
                    @endif
                </h2>
                <p class="pulih-section-subtitle pulih-text-secondary mb-0">
                    Ketuk salah satu kartu untuk membuka rincian kunjungan kontrol Anda
                </p>
            </div>

            @if ($activeFilter === 'scheduled')
                <a href="{{ $schedulesUrl }}" class="btn-pulih-soft pulih-link-pill">
                    <span>Buka Jadwal</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @else
                <a href="{{ $historyUrl }}" class="btn-pulih-soft pulih-link-pill">
                    <span>Semua Riwayat</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @endif
        </div>

        @if ($combinedRecent->isNotEmpty())
            <div class="d-flex flex-column gap-3">
                @foreach ($combinedRecent as $item)
                    @php
                        $status = (string) ($item->status ?? 'scheduled');
                        $isCompleted = $status === 'completed';
                        $isCancelled = $status === 'cancelled';
                        $poliName = $item->poli_layanan ?? 'Kontrol Kesehatan';
                        $dateFormatted = $formatDate($item->tanggal_kontrol ?? null, 'l, d F Y');
                        $timeFormatted = $formatTime($item->waktu_kontrol ?? null);
                    @endphp
                    <a
                        href="{{ $detailUrl($item) }}"
                        class="pulih-card-list pulih-activity-item {{ $loop->even ? 'pulih-activity-item--white' : '' }} text-decoration-none"
                    >
                        <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                            {{-- Badge Ikon di Kiri (Pink untuk Riwayat Selesai, Indigo untuk Jadwal) --}}
                            <span
                                class="pulih-icon-badge pulih-activity-icon {{ $isCompleted ? 'pulih-icon-badge--pink' : 'pulih-icon-badge--indigo' }}"
                                aria-hidden="true"
                            >
                                <i class="bi {{ $isCompleted ? 'bi-clipboard2-check-fill' : ($isCancelled ? 'bi-calendar2-x-fill' : 'bi-calendar2-week-fill') }}"></i>
                            </span>

                            {{-- Nama Poli + Tanggal/Jam di Tengah --}}
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h3 class="pulih-activity-title mb-0 text-truncate">{{ $poliName }}</h3>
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
                                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                                        <span>{{ $dateFormatted }}</span>
                                    </span>
                                    <span class="pulih-activity-meta-item">
                                        <i class="bi bi-clock" aria-hidden="true"></i>
                                        <span>{{ $timeFormatted }}</span>
                                    </span>
                                </div>

                                @if (! empty($item->catatan))
                                    <p class="pulih-activity-note d-none d-md-block mb-0 mt-1 text-truncate">
                                        {{ $item->catatan }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Tautan / Indikator Detail di Kanan --}}
                        <span class="pulih-activity-action flex-shrink-0">
                            <span class="d-none d-sm-inline">Lihat Detail</span>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="pulih-card p-4 p-lg-5 text-center">
                <div class="pulih-icon-badge pulih-icon-badge--pink mx-auto mb-3">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                </div>
                <h3 class="h5 fw-bold mb-1">Belum ada data kontrol yang ditampilkan</h3>
                <p class="pulih-text-secondary mb-0">
                    @if ($searchQuery !== '')
                        Tidak ditemukan jadwal maupun riwayat kontrol dengan kata kunci <strong>"{{ $searchQuery }}"</strong>.
                    @elseif ($activeFilter === 'completed')
                        Riwayat kunjungan kontrol yang telah selesai akan muncul di bagian ini.
                    @else
                        Jadwal dan riwayat kontrol Anda akan muncul di sini setelah dicatat oleh petugas kesehatan.
                    @endif
                </p>
                @if ($searchQuery !== '' || $activeFilter !== 'all')
                    <div class="mt-3">
                        <a href="{{ $dashboardUrl }}" class="btn-pulih-soft">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            <span>Tampilkan Semua Kontrol</span>
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- ==================================================================
         4. CATATAN INFO HALUS PENGINGAT RESMI VIA EMAIL PASIEN
         ================================================================== --}}
    <aside class="pulih-info-banner" aria-label="Informasi pengiriman pengingat email">
        <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
            <i class="bi bi-envelope-check-fill"></i>
        </span>
        <div class="pulih-info-banner-text">
            <strong class="pulih-text-primary">Pengingat Resmi Dikirim ke Email:</strong>
            Seluruh pengingat jadwal kontrol dikirimkan langsung oleh petugas administrasi ke email Anda
            @if ($patientEmail)
                (<span class="fw-semibold pulih-text-primary">{{ $patientEmail }}</span>).
            @else
                yang terdaftar di fasilitas kesehatan.
            @endif
            Silakan periksa kotak masuk email Anda secara berkala menjelang hari kontrol.
        </div>
    </aside>
@endsection
