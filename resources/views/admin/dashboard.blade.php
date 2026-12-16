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
    {{-- ==================================================================
         1. HEADER SAPAAN & PINTASAN AKSI CEPAT ADMINISTRASI
         ================================================================== --}}
    <section class="mb-4" aria-labelledby="adminDashboardHeading">
        <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3">
            <div>
                <span class="pulih-pill-badge pulih-badge-indigo mb-2">
                    <i class="bi bi-hospital-fill" aria-hidden="true"></i>
                    <span>Ringkasan Operasional Faskes</span>
                </span>
                <h1 id="adminDashboardHeading" class="pulih-page-title mb-1">
                    Selamat bertugas, {{ $adminFirstName }}!
                </h1>
                <p class="pulih-text-secondary mb-0">
                    Pantau data pasien PTM aktif, jadwal kontrol mendatang, dan status pengiriman pengingat email hari ini.
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ $patientsUrl }}" class="btn-pulih-primary">
                    <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                    <span>Registrasi Pasien</span>
                </a>
                <a href="{{ $schedulesUrl }}" class="btn-pulih-soft">
                    <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i>
                    <span>Tambah Jadwal</span>
                </a>
                <a href="{{ $remindersUrl }}" class="btn-pulih-soft">
                    <i class="bi bi-send-check-fill" aria-hidden="true"></i>
                    <span>Kirim Reminder</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         2. KARTU RINGKASAN STATISTIK UTAMA (4 METRIK INTI)
         ================================================================== --}}
    <section class="mb-4 mb-lg-5" aria-label="Statistik ringkasan administrasi">
        <div class="row g-3 g-lg-4">
            {{-- Metrik 1: Jumlah Pasien --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $patientsUrl }}" class="pulih-card pulih-stat-card text-decoration-none">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                        <span class="pulih-icon-badge pulih-icon-badge--indigo" aria-hidden="true">
                            <i class="bi bi-people-fill"></i>
                        </span>
                        <span class="pulih-status-chip pulih-badge-indigo">Akun Otomatis</span>
                    </div>
                    <div class="pulih-stat-value pulih-font-readable">{{ $resolvedTotalPatients }}</div>
                    <div class="pulih-stat-label">Total Pasien Terdaftar</div>
                    <div class="pulih-stat-footnote mt-2">
                        @if ($resolvedActivePatients !== null)
                            <span><strong>{{ (int) $resolvedActivePatients }}</strong> akun pasien aktif</span>
                        @else
                            <span>Kelola data &amp; registrasi awal</span>
                        @endif
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </div>
                </a>
            </div>

            {{-- Metrik 2: Jadwal Kontrol Mendatang --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $schedulesUrl }}" class="pulih-card-gradient pulih-stat-card pulih-stat-card--gradient text-decoration-none">
                    <div class="position-relative z-1 d-flex flex-column h-100">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <span class="pulih-highlight-icon" aria-hidden="true">
                                <i class="bi bi-calendar2-week-fill"></i>
                            </span>
                            <span class="pulih-highlight-badge">Terjadwal</span>
                        </div>
                        <div class="pulih-stat-value pulih-stat-value--white pulih-font-readable">{{ $resolvedUpcomingSchedules }}</div>
                        <div class="pulih-stat-label pulih-stat-label--white">Jadwal Kontrol Mendatang</div>
                        <div class="pulih-stat-footnote pulih-stat-footnote--white mt-2">
                            @if ($resolvedCompletedSchedules > 0)
                                <span>{{ $resolvedCompletedSchedules }} kunjungan selesai</span>
                            @else
                                <span>Pantau &amp; tandai kunjungan selesai</span>
                            @endif
                            <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                        </div>
                    </div>
                </a>
            </div>

            {{-- Metrik 3: Status Email Reminder Terkirim --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $remindersUrl }}" class="pulih-card pulih-stat-card text-decoration-none">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                        <span class="pulih-icon-badge pulih-badge-success" aria-hidden="true">
                            <i class="bi bi-envelope-check-fill"></i>
                        </span>
                        @if ($deliveryRate !== null)
                            <span class="pulih-status-chip pulih-badge-success pulih-font-readable">{{ $deliveryRate }}% Sukses</span>
                        @else
                            <span class="pulih-status-chip pulih-badge-success">Terkirim</span>
                        @endif
                    </div>
                    <div class="pulih-stat-value pulih-font-readable">{{ $resolvedSentReminders }}</div>
                    <div class="pulih-stat-label">Reminder Email Terkirim</div>
                    <div class="pulih-stat-footnote mt-2">
                        <span>Dari total {{ $resolvedTotalReminders }} pengiriman</span>
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </div>
                </a>
            </div>

            {{-- Metrik 4: Status Gagal / Antrean Reminder --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $remindersUrl }}" class="pulih-card pulih-stat-card text-decoration-none">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                        <span class="pulih-icon-badge {{ $resolvedFailedReminders > 0 ? 'pulih-badge-danger' : 'pulih-icon-badge--pink' }}" aria-hidden="true">
                            <i class="bi {{ $resolvedFailedReminders > 0 ? 'bi-envelope-exclamation-fill' : 'bi-send-fill' }}"></i>
                        </span>
                        @if ($resolvedFailedReminders > 0)
                            <span class="pulih-status-chip pulih-badge-danger">Perlu Kirim Ulang</span>
                        @else
                            <span class="pulih-status-chip pulih-badge-indigo">Terkendali</span>
                        @endif
                    </div>
                    <div class="pulih-stat-value pulih-font-readable">{{ $resolvedFailedReminders }}</div>
                    <div class="pulih-stat-label">Reminder Gagal Terkirim</div>
                    <div class="pulih-stat-footnote mt-2">
                        @if ($resolvedQueuedReminders > 0)
                            <span>{{ $resolvedQueuedReminders }} pesan dalam antrean</span>
                        @elseif ($resolvedFailedReminders > 0)
                            <span>Buka log untuk kirim ulang</span>
                        @else
                            <span>Seluruh email terkirim lancar</span>
                        @endif
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </div>
                </a>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         3. TABEL SINGKAT TERBARU (JADWAL MENDATANG & LOG EMAIL REMINDER)
         ================================================================== --}}
    <div class="row g-4">
        {{-- Tabel Singkat 1: Jadwal Kontrol Mendatang / Terbaru --}}
        <div class="col-12 col-xl-7">
            <section class="pulih-card-lg pulih-admin-panel h-100" aria-labelledby="recentSchedulesHeading">
                <div class="pulih-admin-panel-header">
                    <div>
                        <h2 id="recentSchedulesHeading" class="h5 fw-bold mb-1">Jadwal Kontrol Terdekat</h2>
                        <p class="small pulih-text-secondary mb-0">Daftar jadwal kunjungan pasien yang akan datang</p>
                    </div>
                    <a href="{{ $schedulesUrl }}" class="btn-pulih-soft pulih-link-pill">
                        <span>Kelola Semua</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                @if ($upcomingCollection->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table pulih-admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Pasien</th>
                                    <th scope="col">Poli / Layanan</th>
                                    <th scope="col">Jadwal</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($upcomingCollection->take(5) as $item)
                                    @php
                                        $pName = $item->patient?->nama_lengkap ?? $item->nama_pasien ?? 'Pasien #' . ($item->id_pasien ?? '-');
                                        $pEmail = $item->patient?->email ?? null;
                                        $st = (string) ($item->status ?? 'scheduled');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $pName }}</div>
                                            @if ($pEmail)
                                                <div class="small pulih-text-secondary">{{ $pEmail }}</div>
                                            @endif
                                        </td>
                                        <td class="fw-semibold">{{ $item->poli_layanan ?? 'Kontrol PTM' }}</td>
                                        <td class="pulih-font-readable">
                                            <div class="fw-bold">{{ $formatDate($item->tanggal_kontrol ?? null) }}</div>
                                            <div class="small pulih-text-secondary">{{ $formatTime($item->waktu_kontrol ?? null) }}</div>
                                        </td>
                                        <td>
                                            @if ($st === 'completed')
                                                <span class="pulih-status-chip pulih-badge-success">Selesai</span>
                                            @elseif ($st === 'cancelled')
                                                <span class="pulih-status-chip pulih-badge-danger">Dibatalkan</span>
                                            @else
                                                <span class="pulih-status-chip pulih-badge-indigo">Terjadwal</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($st === 'scheduled' && $hasCompleteRoute && ! empty($item->id))
                                                <form method="POST" action="{{ route('admin.schedules.complete', $item->id) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="pulih-table-btn pulih-table-btn--success" title="Tandai jadwal selesai">
                                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                        <span>Selesai</span>
                                                    </button>
                                                </form>
                                            @else
                                                <a href="{{ $schedulesUrl }}" class="pulih-table-btn">
                                                    <span>Detail</span>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 text-center">
                        <div class="pulih-icon-badge pulih-icon-badge--indigo mx-auto mb-2">
                            <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                        </div>
                        <div class="fw-bold mb-1">Belum ada jadwal mendatang</div>
                        <p class="small pulih-text-secondary mb-3">Tambahkan jadwal kontrol baru untuk pasien terdaftar.</p>
                        <a href="{{ $schedulesUrl }}" class="btn-pulih-soft pulih-link-pill">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>Buat Jadwal Kontrol</span>
                        </a>
                    </div>
                @endif
            </section>
        </div>

        {{-- Tabel Singkat 2: Riwayat Status Email Reminder Terbaru --}}
        <div class="col-12 col-xl-5">
            <section class="pulih-card-lg pulih-admin-panel h-100" aria-labelledby="recentRemindersHeading">
                <div class="pulih-admin-panel-header">
                    <div>
                        <h2 id="recentRemindersHeading" class="h5 fw-bold mb-1">Log Email Reminder Terbaru</h2>
                        <p class="small pulih-text-secondary mb-0">Status pengiriman pengingat ke email pasien</p>
                    </div>
                    <a href="{{ $remindersUrl }}" class="btn-pulih-soft pulih-link-pill">
                        <span>Buka Log</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                @if ($reminderCollection->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table pulih-admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Penerima</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reminderCollection->take(5) as $rem)
                                    @php
                                        $rPatientName = $rem->patient?->nama_lengkap ?? 'Pasien';
                                        $rEmail = $rem->email_tujuan ?? $rem->patient?->email ?? '-';
                                        $rStatus = strtolower((string) ($rem->status_kirim ?? 'queued'));
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $rPatientName }}</div>
                                            <div class="small pulih-text-secondary text-break">{{ $rEmail }}</div>
                                        </td>
                                        <td>
                                            @if ($rStatus === 'sent')
                                                <span class="pulih-status-chip pulih-badge-success">
                                                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Terkirim
                                                </span>
                                            @elseif ($rStatus === 'failed')
                                                <span class="pulih-status-chip pulih-badge-danger">
                                                    <i class="bi bi-x-circle-fill me-1" aria-hidden="true"></i>Gagal
                                                </span>
                                            @else
                                                <span class="pulih-status-chip pulih-badge-warning">
                                                    <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Antrean
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($rStatus === 'failed' && $hasResendRoute && ! empty($rem->id))
                                                <form method="POST" action="{{ route('admin.reminders.resend', $rem->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="pulih-table-btn pulih-table-btn--danger">
                                                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                                                        <span>Kirim Ulang</span>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="small pulih-text-secondary pulih-font-readable">
                                                    {{ $formatDate($rem->dikirim_pada ?? $rem->created_at ?? null, 'd M, H:i') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 text-center">
                        <div class="pulih-icon-badge pulih-icon-badge--pink mx-auto mb-2">
                            <i class="bi bi-envelope-paper-heart" aria-hidden="true"></i>
                        </div>
                        <div class="fw-bold mb-1">Belum ada pengiriman reminder</div>
                        <p class="small pulih-text-secondary mb-3">Kirim pengingat jadwal kontrol langsung ke email pasien.</p>
                        <a href="{{ $remindersUrl }}" class="btn-pulih-soft pulih-link-pill">
                            <i class="bi bi-send" aria-hidden="true"></i>
                            <span>Tulis Reminder</span>
                        </a>
                    </div>
                @endif
            </section>
        </div>
    </div>

    {{-- Tabel Singkat Opsional Pasien Terdaftar Terbaru bila Dikirim oleh Controller --}}
    @if ($patientCollection->isNotEmpty())
        <section class="pulih-card-lg pulih-admin-panel mt-4" aria-labelledby="recentPatientsHeading">
            <div class="pulih-admin-panel-header">
                <div>
                    <h2 id="recentPatientsHeading" class="h5 fw-bold mb-1">Pasien Terdaftar Terbaru</h2>
                    <p class="small pulih-text-secondary mb-0">Akun portal pasien otomatis aktif sejak registrasi awal disimpan</p>
                </div>
                <a href="{{ $patientsUrl }}" class="btn-pulih-soft pulih-link-pill">
                    <span>Data Pasien</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table pulih-admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Nama Lengkap</th>
                            <th scope="col">Tanggal Lahir</th>
                            <th scope="col">Email Pengingat</th>
                            <th scope="col">Status Akun</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($patientCollection->take(5) as $p)
                            @php
                                $accStatus = strtolower((string) ($p->account?->status ?? $p->status ?? 'active'));
                            @endphp
                            <tr>
                                <td class="fw-bold pulih-text-primary">{{ $p->nama_lengkap ?? '-' }}</td>
                                <td class="pulih-font-readable">{{ $formatDate($p->tanggal_lahir ?? null, 'd F Y') }}</td>
                                <td class="text-break">{{ $p->email ?? '-' }}</td>
                                <td>
                                    @if ($accStatus === 'active')
                                        <span class="pulih-status-chip pulih-badge-success">Aktif</span>
                                    @else
                                        <span class="pulih-status-chip pulih-badge-danger">Nonaktif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
