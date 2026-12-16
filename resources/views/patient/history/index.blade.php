@extends('layouts.patient')

@section('title', 'Riwayat Kontrol')

@php
    use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
    use Illuminate\Contracts\Routing\UrlRoutable;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $historyUrl = Route::has('patient.history.index') ? route('patient.history.index') : url('/riwayat');
    $schedulesUrl = Route::has('patient.schedules.index') ? route('patient.schedules.index') : url('/jadwal');
    $hasShowRoute = Route::has('patient.schedules.show');

    $searchQuery = trim((string) ($search ?? request()->query('search', '')));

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

    $rawHistories = $histories ?? collect();
    $isPaginated = $rawHistories instanceof PaginatorContract;

    if ($isPaginated) {
        $historyItems = $rawHistories;
        $totalCount = method_exists($rawHistories, 'total')
            ? $rawHistories->total()
            : count($rawHistories);
    } else {
        $historyCollection = collect($rawHistories);

        // Fallback pencarian ringan apabila view diuji mandiri tanpa pemfilteran dari controller
        if (! isset($search) && $searchQuery !== '') {
            $needle = Str::lower($searchQuery);
            $historyCollection = $historyCollection->filter(static function ($item) use ($needle, $formatDate): bool {
                $haystack = Str::lower(implode(' ', [
                    (string) ($item->poli_layanan ?? ''),
                    (string) ($item->catatan ?? ''),
                    $formatDate($item->tanggal_kontrol ?? null, 'l, d F Y'),
                ]));

                return str_contains($haystack, $needle);
            })->values();
        }

        $historyItems = $historyCollection;
        $totalCount = $historyCollection->count();
    }

    $hasItems = count($historyItems) > 0;
@endphp

@section('content')
    {{-- ==================================================================
         1. HEADER RIWAYAT KONTROL & KOLOM PENCARIAN MEMBULAT
         ================================================================== --}}
    <section class="mb-4" aria-labelledby="historyPageHeading">
        <div class="row align-items-lg-end g-3 g-lg-4">
            <div class="col-12 col-lg-7">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="pulih-pill-badge pulih-badge-pink">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span>Arsip Kunjungan Selesai</span>
                    </span>
                    <span class="pulih-pill-badge pulih-badge-success pulih-font-readable">
                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        <span>{{ $totalCount }} Riwayat Selesai</span>
                    </span>
                </div>

                <h1 id="historyPageHeading" class="pulih-page-title mb-1">Riwayat Kontrol</h1>
                <p class="pulih-text-secondary mb-0">
                    Daftar kunjungan kontrol kesehatan Anda yang telah selesai dilaksanakan beserta catatan dari petugas.
                </p>
            </div>

            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ $historyUrl }}" role="search" aria-label="Cari riwayat kontrol">
                    <div class="pulih-search-box">
                        <span class="pulih-search-icon" aria-hidden="true">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $searchQuery }}"
                            class="form-control pulih-search-input"
                            placeholder="Cari poli, layanan, atau catatan riwayat..."
                            aria-label="Cari poli, layanan, atau catatan riwayat"
                        >
                        @if ($searchQuery !== '')
                            <a
                                href="{{ $historyUrl }}"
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
    </section>

    {{-- ==================================================================
         2. DAFTAR KARTU RIWAYAT SELESAI (COMPLETED)
         - Badge status hijau lembut & tombol Lihat Detail
         ================================================================== --}}
    <section aria-labelledby="completedHistoryListHeading">
        <h2 id="completedHistoryListHeading" class="visually-hidden">Daftar Kunjungan Kontrol Selesai</h2>

        @if ($searchQuery !== '')
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <p class="pulih-text-secondary mb-0">
                    Menampilkan hasil pencarian untuk <strong class="pulih-text-primary">"{{ $searchQuery }}"</strong>
                    ({{ $totalCount }} riwayat ditemukan).
                </p>
                <a href="{{ $historyUrl }}" class="btn-pulih-soft pulih-link-pill">
                    <i class="bi bi-x-circle" aria-hidden="true"></i>
                    <span>Reset Pencarian</span>
                </a>
            </div>
        @endif

        @if ($hasItems)
            <div class="d-flex flex-column gap-3">
                @foreach ($historyItems as $historyItem)
                    @php
                        $poliName = $historyItem->poli_layanan ?? 'Kontrol Kesehatan';
                        $dateFormatted = $formatDate($historyItem->tanggal_kontrol ?? null, 'l, d F Y');
                        $timeFormatted = $formatTime($historyItem->waktu_kontrol ?? null);
                        $itemDetailUrl = $detailUrl($historyItem);
                    @endphp
                    <article class="pulih-card pulih-history-card">
                        <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
                            {{-- Badge Ikon Sisi Kiri --}}
                            <span class="pulih-icon-badge pulih-history-card-icon pulih-icon-badge--pink" aria-hidden="true">
                                <i class="bi bi-clipboard2-check-fill"></i>
                            </span>

                            {{-- Rincian Riwayat Kontrol --}}
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h3 class="pulih-schedule-card-title mb-0">
                                        <a href="{{ $itemDetailUrl }}" class="pulih-card-title-link">
                                            {{ $poliName }}
                                        </a>
                                    </h3>

                                    {{-- Badge Status Hijau Lembut --}}
                                    <span class="pulih-history-status-badge pulih-badge-success">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                        <span>Selesai</span>
                                    </span>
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

                                @if (! empty($historyItem->catatan))
                                    <p class="pulih-history-card-note mb-0 mt-2">
                                        {{ Str::limit($historyItem->catatan, 130) }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Tombol Lihat Detail --}}
                        <div class="pulih-history-card-actions flex-shrink-0">
                            <a
                                href="{{ $itemDetailUrl }}"
                                class="btn-pulih-soft pulih-history-detail-btn"
                                aria-label="Lihat detail riwayat {{ $poliName }} tanggal {{ $dateFormatted }}"
                            >
                                <span>Lihat Detail</span>
                                <i class="bi bi-arrow-right-short fs-5" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($isPaginated && method_exists($historyItems, 'hasPages') && $historyItems->hasPages())
                <div class="mt-4">
                    {{ $historyItems->withQueryString()->links() }}
                </div>
            @endif
        @else
            <div class="pulih-card p-4 p-lg-5 text-center">
                <div class="pulih-icon-badge pulih-icon-badge--pink mx-auto mb-3">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                </div>
                <h3 class="h5 fw-bold mb-2">
                    @if ($searchQuery !== '')
                        Riwayat kontrol tidak ditemukan
                    @else
                        Belum ada riwayat kontrol selesai
                    @endif
                </h3>
                <p class="pulih-text-secondary mb-3">
                    @if ($searchQuery !== '')
                        Tidak ada catatan riwayat kontrol selesai yang cocok dengan kata kunci <strong>"{{ $searchQuery }}"</strong>.
                    @else
                        Jadwal kontrol yang telah selesai dilaksanakan dan diperbarui oleh petugas kesehatan akan otomatis tersimpan di halaman ini.
                    @endif
                </p>

                <div class="d-flex flex-wrap align-items-center justify-content-center gap-2">
                    @if ($searchQuery !== '')
                        <a href="{{ $historyUrl }}" class="btn-pulih-primary">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            <span>Tampilkan Semua Riwayat</span>
                        </a>
                    @else
                        <a href="{{ $schedulesUrl }}" class="btn-pulih-soft">
                            <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                            <span>Lihat Jadwal Kontrol Mendatang</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
