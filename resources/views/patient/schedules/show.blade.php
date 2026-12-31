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
    <div class="pulih-detail-narrow">
        <a href="{{ $backUrl }}" class="d-inline-flex align-items-center gap-2 fw-bold text-decoration-none mb-3 pulih-touch-target">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>{{ $isCompleted ? 'Kembali ke Riwayat' : 'Kembali ke Jadwal' }}
        </a>

        <article class="pulih-card overflow-hidden mb-3" aria-labelledby="detailServiceHeading">
            <header class="pulih-card-gradient pulih-next-card rounded-0">
                @if ($scheduleCarbon)
                    <div class="pulih-next-date">
                        <span>{{ $scheduleCarbon->copy()->locale('id')->translatedFormat('l') }}</span>
                        <strong>{{ $scheduleCarbon->day }}</strong>
                        <span>{{ $scheduleCarbon->copy()->locale('id')->translatedFormat('F') }}</span>
                    </div>
                @endif
                <div>
                    @if ($relativeLabel)
                        <div class="small fw-semibold mb-1">{{ $relativeLabel }}</div>
                    @endif
                    <h1 id="detailServiceHeading" class="h3 fw-bold text-white mb-0">{{ $poliName }}</h1>
                </div>
            </header>

            <div class="p-4">
                <dl class="pulih-detail-rows">
                    <dt>Hari dan tanggal</dt><dd>{{ $dateFullLabel }}</dd>
                    <dt>Jam</dt><dd>Pukul {{ $timeLabel }}</dd>
                    <dt>Status</dt><dd>{{ $isCompleted ? 'Selesai' : ($isCancelled ? 'Dibatalkan' : 'Terjadwal') }}</dd>
                </dl>

                <div class="pulih-side-meta p-3 mb-3">
                    <div class="fw-bold small mb-1">Catatan petugas</div>
                    <div>{{ $adminNote !== '' ? $adminNote : 'Belum ada catatan.' }}</div>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <span class="pulih-tile pulih-tile--aksen" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                    <div>
                        <div class="fw-bold small">
                            {{ match ($latestReminderStatus) {
                                'sent' => 'Pengingat email terkirim',
                                'queued' => 'Pengingat email dalam antrean',
                                'failed' => 'Pengingat email belum berhasil terkirim',
                                default => 'Pengingat email belum dikirim',
                            } }}
                        </div>
                        <div class="small pulih-text-secondary">
                            @if ($latestReminderStatus === 'sent' && $latestSentAt)
                                {{ $latestSentAt }}
                            @elseif ($targetEmail)
                                Tujuan: {{ $targetEmail }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </article>

        @if (! $isCompleted)
            <div class="pulih-info-strip">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>{{ $isCancelled ? 'Jadwal ini dibatalkan. Hubungi petugas administrasi untuk jadwal pengganti.' : 'Tidak bisa datang di tanggal ini? Hubungi petugas administrasi untuk mengubah jadwal.' }}</span>
            </div>
        @endif
    </div>
@endsection
