@extends('layouts.patient')

@php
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

    $scheduleObj = $schedule ?? null;
    $status = (string) ($scheduleObj?->status ?? 'scheduled');
    $isCompleted = $status === 'completed';
    $isCancelled = $status === 'cancelled';

    $pageTitle = $isCompleted ? 'Detail Riwayat Kontrol' : 'Detail Jadwal Kontrol';

    $dashboardUrl = Route::has('patient.dashboard') ? route('patient.dashboard') : url('/');
    $schedulesUrl = Route::has('patient.schedules.index') ? route('patient.schedules.index') : url('/jadwal');
    $historyUrl = Route::has('patient.history.index') ? route('patient.history.index') : url('/riwayat');

    $backUrl = $isCompleted ? $historyUrl : $schedulesUrl;
    $backLabel = $isCompleted ? 'Kembali ke Riwayat Kontrol' : 'Kembali ke Jadwal Kontrol';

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

    $poliName = trim((string) ($scheduleObj?->poli_layanan ?? 'Kontrol Kesehatan'));
    if ($poliName === '') {
        $poliName = 'Kontrol Kesehatan';
    }

    $scheduleCarbon = $toCarbon($scheduleObj?->tanggal_kontrol ?? null);
    $dateFullLabel = $scheduleCarbon
        ? $scheduleCarbon->copy()->locale('id')->translatedFormat('l, d F Y')
        : (! empty($scheduleObj?->tanggal_kontrol) ? (string) $scheduleObj->tanggal_kontrol : '-');

    $rawTime = trim((string) ($scheduleObj?->waktu_kontrol ?? ''));
    if ($rawTime === '') {
        $timeLabel = '-';
    } elseif (str_ends_with(strtoupper($rawTime), 'WIB')) {
        $timeLabel = $rawTime;
    } else {
        try {
            $timeLabel = Carbon::parse($rawTime)->format('H:i') . ' WIB';
        } catch (\Throwable) {
            $timeLabel = $rawTime . ' WIB';
        }
    }

    $relativeLabel = null;
    if (! $isCompleted && ! $isCancelled && $scheduleCarbon) {
        $diffDays = (int) today()->diffInDays($scheduleCarbon->copy()->startOfDay(), false);
        if ($diffDays === 0) {
            $relativeLabel = 'Hari Ini';
        } elseif ($diffDays === 1) {
            $relativeLabel = 'Besok';
        } elseif ($diffDays > 1 && $diffDays <= 60) {
            $relativeLabel = $diffDays . ' Hari Lagi';
        }
    }

    $adminNote = trim((string) ($scheduleObj?->catatan ?? ''));

    // Chip Kategori Layanan (Layar 3 Referensi — Read-Only)
    $serviceChips = [
        [
            'label' => $poliName,
            'icon' => 'bi-hospital-fill',
            'variant' => 'primary',
        ],
    ];

    if (Str::lower($poliName) !== 'kontrol ptm') {
        $serviceChips[] = [
            'label' => 'Kontrol PTM',
            'icon' => 'bi-heart-pulse-fill',
            'variant' => 'indigo',
        ];
    } else {
        $serviceChips[] = [
            'label' => 'Pemeriksaan Berkala',
            'icon' => 'bi-heart-pulse-fill',
            'variant' => 'indigo',
        ];
    }

    $serviceChips[] = [
        'label' => $isCompleted ? 'Kunjungan Selesai' : ($isCancelled ? 'Jadwal Dibatalkan' : 'Kunjungan Terjadwal'),
        'icon' => $isCompleted ? 'bi-check-circle-fill' : ($isCancelled ? 'bi-x-circle-fill' : 'bi-calendar2-check-fill'),
        'variant' => $isCompleted ? 'success' : ($isCancelled ? 'danger' : 'pink'),
    ];

    $serviceChips[] = [
        'label' => 'Pengingat via Email',
        'icon' => 'bi-envelope-check-fill',
        'variant' => 'indigo',
    ];

    // Koleksi pengingat email terkait jadwal ini
    $rawReminders = $reminders ?? ($scheduleObj?->emailReminders ?? []);
    $reminderCollection = collect($rawReminders)
        ->sortByDesc(function ($r) use ($toCarbon): int {
            $ts = $toCarbon($r->dikirim_pada ?? $r->created_at ?? null);

            return $ts ? $ts->getTimestamp() : 0;
        })
        ->values();

    $latestReminder = $reminderCollection->first();
    $latestReminderStatus = strtolower((string) ($latestReminder?->status_kirim ?? 'none'));
    $targetEmail = $latestReminder?->email_tujuan ?? $resolvedPatient?->email ?? null;

    $formatDateTime = static function ($dtValue) use ($toCarbon): ?string {
        $parsed = $toCarbon($dtValue);
        if (! $parsed) {
            return null;
        }

        return $parsed->locale('id')->translatedFormat('d F Y, H:i') . ' WIB';
    };

    $latestSentAt = $formatDateTime($latestReminder?->dikirim_pada ?? null)
        ?? $formatDateTime($latestReminder?->created_at ?? null);
@endphp

@section('title', $pageTitle)

@section('content')
    {{-- ==================================================================
         1. BARIS NAVIGASI KEMBALI (RAMAH LANSIA, TARGET SENTUH >= 44px)
         ================================================================== --}}
    <nav class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" aria-label="Navigasi kembali">
        <a href="{{ $backUrl }}" class="pulih-back-btn">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>{{ $backLabel }}</span>
        </a>

        <a href="{{ $dashboardUrl }}" class="btn-pulih-soft pulih-link-pill">
            <i class="bi bi-house-door" aria-hidden="true"></i>
            <span>Ke Beranda</span>
        </a>
    </nav>

    {{-- ==================================================================
         2. ADAPTASI BERSIH LAYAR 3 REFERENSI (READ-ONLY)
         - Mobile: 1 kolom kartu membulat terpusat
         - Desktop: 2 kolom proporsional (Kiri: Kartu Rincian Utama Layar 3, Kanan: Panel Status Email Reminder)
         ================================================================== --}}
    <div class="row g-4 align-items-start">
        {{-- KOLOM UTAMA: Kartu Detail Jadwal / Riwayat Gaya Layar 3 --}}
        <div class="col-12 col-lg-7">
            <article class="pulih-card-lg pulih-detail-sheet" aria-labelledby="detailServiceHeading">
                {{-- Header Gradien Biru-Indigo di Atas Kartu Layar 3 --}}
                <header class="pulih-detail-hero">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <span class="pulih-highlight-badge">
                            <i class="bi {{ $isCompleted ? 'bi-clipboard2-check-fill' : 'bi-calendar2-week-fill' }} me-1" aria-hidden="true"></i>
                            <span>{{ $pageTitle }}</span>
                        </span>

                        <div class="d-flex align-items-center gap-2">
                            @if ($relativeLabel)
                                <span class="pulih-highlight-countdown">{{ $relativeLabel }}</span>
                            @endif

                            @if ($isCompleted)
                                <span class="pulih-detail-status-pill pulih-detail-status-pill--success">
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                    <span>Selesai</span>
                                </span>
                            @elseif ($isCancelled)
                                <span class="pulih-detail-status-pill pulih-detail-status-pill--danger">
                                    <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                    <span>Dibatalkan</span>
                                </span>
                            @else
                                <span class="pulih-detail-status-pill pulih-detail-status-pill--scheduled">
                                    <i class="bi bi-clock-fill" aria-hidden="true"></i>
                                    <span>Terjadwal</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <h1 id="detailServiceHeading" class="pulih-detail-title mb-1">
                        {{ $poliName }}
                    </h1>
                    <p class="pulih-detail-subtitle mb-0">
                        @if ($isCompleted)
                            Kunjungan kontrol ini telah selesai dilaksanakan dan tercatat dalam riwayat Anda.
                        @elseif ($isCancelled)
                            Jadwal kontrol ini berstatus dibatalkan oleh bagian administrasi.
                        @else
                            Informasi jadwal kunjungan kontrol Anda di fasilitas kesehatan.
                        @endif
                    </p>
                </header>

                {{-- Isi Kartu Putih Membulat (Tipografi Label & Nilai Lega — Layar 3) --}}
                <div class="pulih-detail-body">
                    {{-- Grid Tanggal & Jam Kontrol --}}
                    <div class="pulih-detail-grid mb-4">
                        <div class="pulih-detail-field">
                            <div class="pulih-detail-label">
                                <i class="bi bi-calendar-event-fill text-primary" aria-hidden="true"></i>
                                <span>Tanggal Kontrol</span>
                            </div>
                            <div class="pulih-detail-value pulih-font-readable">
                                {{ $dateFullLabel }}
                            </div>
                        </div>

                        <div class="pulih-detail-field">
                            <div class="pulih-detail-label">
                                <i class="bi bi-clock-fill text-primary" aria-hidden="true"></i>
                                <span>Jam Kontrol</span>
                            </div>
                            <div class="pulih-detail-value pulih-font-readable">
                                {{ $timeLabel }}
                            </div>
                        </div>
                    </div>

                    {{-- Chip Kategori Layanan (Adaptasi Chip Kategori di Layar 3 Referensi) --}}
                    <div class="mb-4">
                        <div class="pulih-detail-section-label mb-2">Kategori &amp; Jenis Layanan</div>
                        <div class="pulih-service-chips" aria-label="Kategori layanan kontrol">
                            @foreach ($serviceChips as $chip)
                                @php
                                    $chipClass = match ($chip['variant']) {
                                        'primary' => 'pulih-service-chip--primary',
                                        'pink' => 'pulih-badge-pink',
                                        'success' => 'pulih-badge-success',
                                        'danger' => 'pulih-badge-danger',
                                        default => 'pulih-badge-indigo',
                                    };
                                @endphp
                                <span class="pulih-service-chip {{ $chipClass }}">
                                    <i class="bi {{ $chip['icon'] }}" aria-hidden="true"></i>
                                    <span>{{ $chip['label'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    {{-- Catatan Petugas Administrasi --}}
                    <div class="mb-4">
                        <div class="pulih-detail-section-label mb-2">Catatan Petugas Administrasi</div>
                        <div class="pulih-admin-note-box">
                            <span class="pulih-icon-badge pulih-icon-badge--indigo pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
                                <i class="bi bi-journal-medical"></i>
                            </span>
                            <div class="min-w-0">
                                @if ($adminNote !== '')
                                    <p class="pulih-admin-note-text mb-0">{{ $adminNote }}</p>
                                @else
                                    <p class="pulih-admin-note-text pulih-text-secondary mb-0">
                                        @if ($isCompleted)
                                            Tidak ada catatan tambahan pada kunjungan ini. Tetap jalankan pola hidup sehat dan ikuti jadwal kontrol berikutnya.
                                        @else
                                            Belum ada catatan khusus dari petugas administrasi. Mohon hadir 15 menit lebih awal dengan membawa kartu identitas serta buku kontrol.
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Biru-Indigo Penuh di Bawah Kartu (Gaya CTA Layar 3 dalam Alur Read-Only) --}}
                    <a href="{{ $backUrl }}" class="btn-pulih-primary w-100 pulih-btn-lg">
                        <i class="bi bi-arrow-left-short fs-4" aria-hidden="true"></i>
                        <span>{{ $backLabel }}</span>
                    </a>
                </div>
            </article>
        </div>

        {{-- KOLOM KANAN: Panel Info Status Pengiriman Email Reminder Terkait --}}
        <div class="col-12 col-lg-5">
            <aside class="pulih-card-lg p-4" aria-labelledby="reminderStatusHeading">
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if ($latestReminderStatus === 'sent')
                        <span class="pulih-icon-badge pulih-badge-success" aria-hidden="true">
                            <i class="bi bi-envelope-check-fill"></i>
                        </span>
                    @elseif ($latestReminderStatus === 'queued')
                        <span class="pulih-icon-badge pulih-badge-warning" aria-hidden="true">
                            <i class="bi bi-envelope-paper-fill"></i>
                        </span>
                    @elseif ($latestReminderStatus === 'failed')
                        <span class="pulih-icon-badge pulih-badge-danger" aria-hidden="true">
                            <i class="bi bi-envelope-exclamation-fill"></i>
                        </span>
                    @else
                        <span class="pulih-icon-badge pulih-icon-badge--indigo" aria-hidden="true">
                            <i class="bi bi-envelope-fill"></i>
                        </span>
                    @endif

                    <div class="min-w-0">
                        <h2 id="reminderStatusHeading" class="h5 fw-bold mb-1">Status Pengingat Email</h2>
                        <p class="small pulih-text-secondary mb-0">Informasi pengiriman pengingat jadwal ini</p>
                    </div>
                </div>

                {{-- Ringkasan Status Pengiriman --}}
                @if ($latestReminderStatus === 'sent')
                    <div class="pulih-reminder-status-card pulih-reminder-status-card--sent mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <span class="pulih-status-chip pulih-badge-success">
                                <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Terkirim ke Email
                            </span>
                            @if ($reminderCollection->count() > 1)
                                <span class="small fw-semibold pulih-text-secondary pulih-font-readable">
                                    {{ $reminderCollection->count() }}x tercatat
                                </span>
                            @endif
                        </div>

                        <p class="mb-2 pulih-text-primary fw-semibold">
                            Pengingat resmi untuk jadwal ini telah berhasil dikirimkan ke email Anda.
                        </p>

                        <div class="pulih-reminder-meta-list">
                            @if ($targetEmail)
                                <div class="pulih-reminder-meta-row">
                                    <span class="pulih-text-secondary">Email Tujuan</span>
                                    <span class="fw-bold pulih-text-primary text-break">{{ $targetEmail }}</span>
                                </div>
                            @endif
                            @if ($latestSentAt)
                                <div class="pulih-reminder-meta-row">
                                    <span class="pulih-text-secondary">Waktu Kirim</span>
                                    <span class="fw-bold pulih-text-primary pulih-font-readable">{{ $latestSentAt }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @elseif ($latestReminderStatus === 'queued')
                    <div class="pulih-reminder-status-card pulih-reminder-status-card--queued mb-3">
                        <div class="mb-2">
                            <span class="pulih-status-chip pulih-badge-warning">
                                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Dalam Antrean Kirim
                            </span>
                        </div>
                        <p class="mb-2 pulih-text-primary fw-semibold">
                            Pengingat email sedang disiapkan dalam antrean pengiriman oleh sistem administrasi.
                        </p>
                        @if ($targetEmail)
                            <div class="small pulih-text-secondary">
                                Akan dikirimkan ke <strong class="pulih-text-primary text-break">{{ $targetEmail }}</strong>.
                            </div>
                        @endif
                    </div>
                @elseif ($latestReminderStatus === 'failed')
                    <div class="pulih-reminder-status-card pulih-reminder-status-card--failed mb-3">
                        <div class="mb-2">
                            <span class="pulih-status-chip pulih-badge-danger">
                                <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Pengiriman Email Tertunda
                            </span>
                        </div>
                        <p class="mb-2 pulih-text-primary fw-semibold">
                            Pesan pengingat belum berhasil masuk ke kotak email Anda.
                        </p>
                        <p class="small pulih-text-secondary mb-0">
                            Tidak perlu khawatir — <strong>jadwal kontrol Anda di halaman ini tetap sah dan berlaku</strong>. Petugas administrasi dapat mengirimkan ulang email pengingat.
                        </p>
                    </div>
                @else
                    <div class="pulih-reminder-status-card pulih-reminder-status-card--empty mb-3">
                        <div class="mb-2">
                            <span class="pulih-status-chip pulih-badge-indigo">
                                <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>Belum Dikirimkan
                            </span>
                        </div>
                        <p class="mb-2 pulih-text-primary fw-semibold">
                            Belum ada log pengiriman email pengingat untuk jadwal ini.
                        </p>
                        <p class="small pulih-text-secondary mb-0">
                            Petugas administrasi akan mengirimkan pengingat resmi ke email Anda
                            @if ($targetEmail)
                                (<strong class="pulih-text-primary text-break">{{ $targetEmail }}</strong>)
                            @endif
                            menjelang hari kunjungan kontrol.
                        </p>
                    </div>
                @endif

                {{-- Pratinjau Pesan Pengingat Terakhir bila Tersedia --}}
                @if ($latestReminder && (! empty($latestReminder->subjek) || ! empty($latestReminder->isi_pesan)))
                    <div class="pulih-reminder-preview">
                        <div class="small fw-bold pulih-text-secondary mb-2">
                            <i class="bi bi-chat-left-text-fill text-primary me-1" aria-hidden="true"></i>
                            Ringkasan Isi Pengingat Terakhir
                        </div>
                        @if (! empty($latestReminder->subjek))
                            <div class="fw-bold pulih-text-primary mb-2">
                                {{ $latestReminder->subjek }}
                            </div>
                        @endif
                        @if (! empty($latestReminder->isi_pesan))
                            <div class="pulih-reminder-message">{{ trim((string) $latestReminder->isi_pesan) }}</div>
                        @endif
                    </div>
                @endif

                {{-- Catatan Kanal Tunggal Email (BR-04) --}}
                <div class="pulih-detail-email-footnote mt-3">
                    <i class="bi bi-shield-check flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div>
                        PULIH hanya mengirimkan pengingat resmi melalui <strong>email pasien</strong> yang terdaftar saat registrasi administrasi.
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
