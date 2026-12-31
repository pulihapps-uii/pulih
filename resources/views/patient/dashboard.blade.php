@extends('layouts.patient')

@section('title', 'Beranda Pasien')

@php
    use Illuminate\Support\Str;

    $searchQuery = $search;
    $dashboardUrl = route('patient.dashboard');
    $historyUrl = route('patient.history.index');

    $formatDate = static fn ($date, string $pattern = 'l, d F Y'): string => $date->copy()->locale('id')->translatedFormat($pattern);
    $formatTime = static fn (?string $time): string => $time ? $time.' WIB' : '-';
    $detailUrl = static fn ($item): string => route('patient.schedules.show', $item->id);

    $relativeDayLabel = static function ($date): ?string {
        $diffDays = (int) today()->diffInDays($date->copy()->startOfDay(), false);

        return match (true) {
            $diffDays === 0 => 'Hari Ini',
            $diffDays === 1 => 'Besok',
            $diffDays > 1 && $diffDays <= 30 => $diffDays.' Hari Lagi',
            default => null,
        };
    };

    // Jadwal terdekat tetap tampil walau daftar mendatang disembunyikan filter.
    $upcomingCollection = $upcomingSchedules;
    if ($nextSchedule && $searchQuery === '' && ! $upcomingCollection->contains('id', $nextSchedule->id)) {
        $upcomingCollection = collect([$nextSchedule])->merge($upcomingCollection);
    }

    $historyCollection = $recentHistory;
@endphp

@section('content')
    @php
        $next = $upcomingCollection->first();
        $after = $upcomingCollection->skip(1)->first();
        $nextRelative = $next ? $relativeDayLabel($next->tanggal_kontrol) : null;
        // Saat mencari, tampilkan semua yang cocok. Selain itu cukup 3 riwayat terbaru.
        $historyRows = $searchQuery === '' ? $historyCollection->take(3) : $historyCollection;
    @endphp

    <section class="row align-items-center g-3 mb-4" aria-labelledby="patientGreetingHeading">
        <div class="col-12 col-lg-7">
            <h1 id="patientGreetingHeading" class="pulih-page-title mb-1">Halo, {{ $patient->nama_lengkap }}!</h1>
            <p class="pulih-text-secondary mb-0">
                @if ($next)
                    Jadwal kontrol Anda {{ $nextRelative ? Str::lower($nextRelative) : 'sudah tercatat' }}.
                @else
                    Belum ada jadwal kontrol mendatang.
                @endif
            </p>
        </div>
        <div class="col-12 col-lg-5">
            <x-search-box :action="$dashboardUrl" :value="$searchQuery" :reset-url="$dashboardUrl"
                placeholder="Cari jadwal atau riwayat" label="Cari jadwal atau riwayat kontrol" />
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
                        <x-poli-icon :poli="$after->poli_layanan" />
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
                    <x-poli-icon :poli="$item->poli_layanan" />
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-bold">{{ $item->poli_layanan }}</span>
                        <span class="d-block small pulih-text-secondary">{{ $formatDate($item->tanggal_kontrol, 'l, j F Y') }}</span>
                    </span>
                    <x-status-chip :status="$item->status" :overdue="$item->isOverdue()" />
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
                    <x-poli-icon :poli="$item->poli_layanan" />
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-bold">{{ $item->poli_layanan }}</span>
                        <span class="d-block small pulih-text-secondary">{{ $formatDate($item->tanggal_kontrol, 'l, j F Y') }}</span>
                    </span>
                    @php $keterangan = $item->status === 'cancelled' ? 'Hubungi petugas administrasi untuk jadwal pengganti.' : $item->catatan; @endphp
                    @if (! empty($keterangan))
                        <span class="d-none d-lg-block small pulih-text-secondary text-truncate col-5">{{ $keterangan }}</span>
                    @endif
                    <x-status-chip :status="$item->status" :overdue="$item->isOverdue()" />
                    <i class="bi bi-chevron-right pulih-text-secondary" aria-hidden="true"></i>
                </a>
            @empty
                <div class="pulih-card p-4 text-center pulih-text-secondary">
                    {{ $searchQuery !== '' ? 'Tidak ada riwayat yang cocok dengan "'.$searchQuery.'".' : 'Riwayat kontrol yang sudah selesai atau dibatalkan akan muncul di sini.' }}
                </div>
            @endforelse
        </div>
    </section>
@endsection
