@extends('layouts.patient')

@section('title', 'Riwayat Kontrol')

@php
    use Illuminate\Support\Str;

    $searchQuery = $search;
    $historyUrl = route('patient.history.index');
    $schedulesUrl = route('patient.schedules.index');

    $formatDate = static fn ($date, string $pattern = 'l, d F Y'): string => $date->copy()->locale('id')->translatedFormat($pattern);
    $formatTime = static fn (?string $time): string => $time ? $time.' WIB' : '-';
    $detailUrl = static fn ($item): string => route('patient.schedules.show', $item->id);

    $historyItems = $histories;
    $totalCount = $histories->count();
    $hasItems = $totalCount > 0;
@endphp

@section('content')
    {{-- ==================================================================
         1. HEADER RIWAYAT KONTROL & KOLOM PENCARIAN MEMBULAT
         ================================================================== --}}
    <section class="mb-4" aria-labelledby="historyPageHeading">
        <div class="row align-items-lg-end g-3 g-lg-4">
            <div class="col-12 col-lg-7">
                <h1 id="historyPageHeading" class="pulih-page-title mb-1">Riwayat Kontrol</h1>
                <p class="pulih-text-secondary mb-0">
                    Kunjungan kontrol yang sudah lewat atau dibatalkan.
                </p>
            </div>

            <div class="col-12 col-lg-5">
                <x-search-box :action="$historyUrl" :value="$searchQuery" :reset-url="$historyUrl"
                    placeholder="Cari poli, layanan, atau catatan riwayat..." label="Cari poli, layanan, atau catatan riwayat" />
            </div>
        </div>
    </section>

    {{-- ==================================================================
         2. DAFTAR KARTU RIWAYAT (SELESAI DAN DIBATALKAN)
         - Badge status hijau lembut & tombol Lihat Detail
         ================================================================== --}}
    <section aria-labelledby="completedHistoryListHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 id="completedHistoryListHeading" class="h4 fw-bold mb-0">Arsip Kunjungan</h2>
            <span class="pulih-pill-badge pulih-badge-indigo pulih-font-readable">{{ $totalCount }} Riwayat</span>
        </div>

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
                            <x-poli-icon :poli="$poliName" />

                            {{-- Rincian Riwayat Kontrol --}}
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h3 class="pulih-schedule-card-title mb-0">
                                        <a href="{{ $itemDetailUrl }}" class="pulih-card-title-link">
                                            {{ $poliName }}
                                        </a>
                                    </h3>

                                    <x-status-chip :status="$historyItem->status" :overdue="$historyItem->isOverdue()" />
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

                                @if ($historyItem->status === 'cancelled')
                                    <p class="pulih-history-card-note mb-0 mt-2">
                                        Hubungi petugas administrasi untuk jadwal pengganti.
                                    </p>
                                @elseif (! empty($historyItem->catatan))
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
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

        @else
            <div class="pulih-card p-4 p-lg-5 text-center">
                <div class="pulih-icon-badge pulih-icon-badge--pink mx-auto mb-3">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                </div>
                <h3 class="h5 fw-bold mb-2">
                    @if ($searchQuery !== '')
                        Riwayat kontrol tidak ditemukan
                    @else
                        Belum ada riwayat kontrol
                    @endif
                </h3>
                <p class="pulih-text-secondary mb-3">
                    @if ($searchQuery !== '')
                        Tidak ada riwayat kontrol yang cocok dengan kata kunci <strong>"{{ $searchQuery }}"</strong>.
                    @else
                        Jadwal kontrol yang sudah selesai atau dibatalkan akan tersimpan di halaman ini.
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
