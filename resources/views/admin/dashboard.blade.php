@extends('layouts.admin')

@section('title', 'Dashboard Administrasi')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;

    $resolvedAdmin = $admin ?? (config('auth.guards.admin') ? auth('admin')->user() : null) ?? auth()->user();
    $adminFirstName = trim((string) ($resolvedAdmin?->nama ?? $resolvedAdmin?->name ?? 'Petugas Administrasi'));

    $patientsUrl = Route::has('admin.patients.index') ? route('admin.patients.index') : url('/admin/patients');
    $schedulesUrl = Route::has('admin.schedules.index') ? route('admin.schedules.index') : url('/admin/schedules');
    $remindersUrl = Route::has('admin.reminders.index') ? route('admin.reminders.index') : url('/admin/reminders');
    $hasCompleteRoute = Route::has('admin.schedules.complete');
    $hasResendRoute = Route::has('admin.reminders.resend');

    $bag = $stats ?? $summary ?? $counts ?? [];

    $upcomingCollection = collect($upcomingSchedules ?? $recentSchedules ?? $schedules ?? []);
    $reminderCollection = collect($recentReminders ?? $latestReminders ?? $reminders ?? $emailReminders ?? []);
    $patientCollection = collect($recentPatients ?? $latestPatients ?? $patients ?? []);

    $resolvedTotalPatients = (int) (
        $totalPatients
        ?? $patientsCount
        ?? $patientCount
        ?? data_get($bag, 'total_patients')
        ?? data_get($bag, 'patients')
        ?? data_get($bag, 'patients_count')
        ?? data_get($bag, 'active_patients')
        ?? $patientCollection->count()
    );

    $resolvedActivePatients = $activePatientsCount
        ?? $activePatients
        ?? data_get($bag, 'active_patients')
        ?? null;

    $resolvedUpcomingSchedules = (int) (
        $upcomingSchedulesCount
        ?? $activeSchedulesCount
        ?? $scheduledCount
        ?? $schedulesCount
        ?? data_get($bag, 'upcoming_schedules')
        ?? data_get($bag, 'active_schedules')
        ?? data_get($bag, 'scheduled_count')
        ?? data_get($bag, 'schedules')
        ?? data_get($bag, 'scheduled')
        ?? $upcomingCollection->where('status', 'scheduled')->count()
    );

    $resolvedCompletedSchedules = (int) (
        $completedSchedulesCount
        ?? $completedCount
        ?? $historiesCount
        ?? data_get($bag, 'completed_schedules')
        ?? data_get($bag, 'completed')
        ?? 0
    );

    $resolvedSentReminders = (int) (
        $sentRemindersCount
        ?? $remindersSentCount
        ?? data_get($bag, 'sent_reminders')
        ?? data_get($bag, 'reminders_sent')
        ?? data_get($bag, 'sent')
        ?? $reminderCollection->where('status_kirim', 'sent')->count()
    );

    $resolvedFailedReminders = (int) (
        $failedRemindersCount
        ?? $remindersFailedCount
        ?? data_get($bag, 'failed_reminders')
        ?? data_get($bag, 'reminders_failed')
        ?? data_get($bag, 'failed')
        ?? $reminderCollection->where('status_kirim', 'failed')->count()
    );

    $resolvedQueuedReminders = (int) (
        $queuedRemindersCount
        ?? data_get($bag, 'queued_reminders')
        ?? data_get($bag, 'queued')
        ?? $reminderCollection->where('status_kirim', 'queued')->count()
    );

    $resolvedTotalReminders = (int) (
        $totalReminders
        ?? $remindersCount
        ?? $emailRemindersCount
        ?? data_get($bag, 'total_reminders')
        ?? data_get($bag, 'reminders')
        ?? ($resolvedSentReminders + $resolvedFailedReminders + $resolvedQueuedReminders)
    );

    $deliveryRate = $resolvedTotalReminders > 0
        ? round(($resolvedSentReminders / $resolvedTotalReminders) * 100)
        : null;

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

    $formatDate = static function ($value, string $pattern = 'd M Y') use ($toCarbon): string {
        $parsed = $toCarbon($value);

        return $parsed ? $parsed->locale('id')->translatedFormat($pattern) : (empty($value) ? '-' : (string) $value);
    };

    $formatTime = static function ($value): string {
        if (empty($value)) {
            return '-';
        }
        $raw = trim((string) $value);
        if (str_ends_with(strtoupper($raw), 'WIB')) {
            return $raw;
        }
        try {
            return Carbon::parse($raw)->format('H:i') . ' WIB';
        } catch (\Throwable) {
            return $raw . ' WIB';
        }
    };
@endphp

@section('content')
    <section class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="pulih-page-title mb-1">Dashboard</h1>
            <p class="pulih-text-secondary mb-0">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ $schedulesUrl }}" class="btn-pulih-soft">Tambah Jadwal</a>
            <a href="{{ $patientsUrl }}" class="btn-pulih-primary"><i class="bi bi-person-plus" aria-hidden="true"></i><span>Daftarkan Pasien</span></a>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Ringkasan">
        @foreach ([
            ['Pasien terdaftar', $resolvedTotalPatients, $patientsUrl],
            ['Jadwal mendatang', $resolvedUpcomingSchedules, $schedulesUrl],
            ['Reminder terkirim', $resolvedSentReminders, $remindersUrl.'?status=sent'],
            ['Reminder gagal', $resolvedFailedReminders, $remindersUrl.'?status=failed'],
        ] as [$label, $value, $url])
            <div class="col-6 col-xl-3">
                <a href="{{ $url }}" class="pulih-card pulih-stat">
                    <span>{{ $label }}</span>
                    <strong class="{{ $label === 'Reminder gagal' && $value > 0 ? 'is-danger' : '' }}">{{ $value }}</strong>
                </a>
            </div>
        @endforeach
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="pulih-card p-3 p-md-4 h-100">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h5 fw-bold mb-0">Jadwal terdekat</h2>
                    <a href="{{ $schedulesUrl }}" class="fw-bold text-decoration-none">Lihat Semua</a>
                </div>
                @forelse ($upcomingCollection->take(5) as $item)
                    <div class="pulih-list-row">
                        <div class="pulih-list-date">
                            <strong>{{ $formatDate($item->tanggal_kontrol ?? null, 'j') }}</strong>
                            <span>{{ $formatDate($item->tanggal_kontrol ?? null, 'M') }}</span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold">{{ $item->patient?->nama_lengkap ?? '-' }}</div>
                            <div class="small pulih-text-secondary">{{ $item->poli_layanan }}, {{ $formatTime($item->waktu_kontrol ?? null) }}</div>
                        </div>
                        @if (($item->status ?? 'scheduled') === 'scheduled' && $hasCompleteRoute)
                            <form method="POST" action="{{ route('admin.schedules.complete', $item->id) }}" class="m-0" data-pulih-confirm="Tandai jadwal {{ $item->patient?->nama_lengkap }} selesai?">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="pulih-table-btn">Tandai Selesai</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="pulih-text-secondary mb-0 py-3">Belum ada jadwal mendatang.</p>
                @endforelse
            </section>
        </div>

        <div class="col-12 col-xl-5">
            <section class="pulih-card p-3 p-md-4 h-100">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h5 fw-bold mb-0">Reminder terbaru</h2>
                    <a href="{{ $remindersUrl }}?status=all" class="fw-bold text-decoration-none">Lihat Semua</a>
                </div>
                @forelse ($reminderCollection->take(5) as $item)
                    @php
                        [$chipLabel, $chipClass] = match ((string) $item->status_kirim) {
                            'sent' => ['Terkirim', 'pulih-badge-success'],
                            'failed' => ['Gagal', 'pulih-badge-danger'],
                            default => ['Antrean', 'pulih-badge-warning'],
                        };
                    @endphp
                    <div class="pulih-list-row">
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate">{{ $item->patient?->nama_lengkap ?? $item->email_tujuan }}</div>
                            <div class="small pulih-text-secondary text-truncate">{{ $item->subjek }}</div>
                        </div>
                        <span class="pulih-status-chip {{ $chipClass }}">{{ $chipLabel }}</span>
                        @if ($item->status_kirim === 'failed' && $hasResendRoute)
                            <form method="POST" action="{{ route('admin.reminders.resend', $item->id) }}" class="m-0" data-pulih-admin-form>
                                @csrf
                                <button type="submit" class="pulih-table-btn">Kirim Ulang</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="pulih-text-secondary mb-0 py-3">Belum ada reminder.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
