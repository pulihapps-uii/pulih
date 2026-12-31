@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;

    $resolvedPatient = $patient ?? null;
    if (! $resolvedPatient && config('auth.guards.patient')) {
        $resolvedPatient = auth('patient')->user();
    }
    if (! $resolvedPatient) {
        $resolvedPatient = auth()->user();
    }

    $patientName = trim((string) ($resolvedPatient?->nama_lengkap ?? $resolvedPatient?->name ?? 'Pasien PULIH'));
    if ($patientName === '') {
        $patientName = 'Pasien PULIH';
    }

    $nameParts = array_values(array_filter(
        preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $patientName) ?? '') ?: []
    ));

    if (count($nameParts) >= 2) {
        $patientInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1));
    } elseif (count($nameParts) === 1) {
        $patientInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
    } else {
        $patientInitials = 'PP';
    }

    $patientEmail = $resolvedPatient?->email ?? null;
    $patientPhone = $resolvedPatient?->no_hp ?? null;
    $patientAddress = $resolvedPatient?->alamat ?? null;
    $patientBirthDate = null;

    if (! empty($resolvedPatient?->tanggal_lahir)) {
        try {
            $patientBirthDate = Carbon::parse($resolvedPatient->tanggal_lahir)
                ->locale('id')
                ->translatedFormat('d F Y');
        } catch (\Throwable) {
            $patientBirthDate = (string) $resolvedPatient->tanggal_lahir;
        }
    }

    $dashboardUrl = Route::has('patient.dashboard') ? route('patient.dashboard') : url('/');
    $schedulesUrl = Route::has('patient.schedules.index') ? route('patient.schedules.index') : url('/jadwal');
    $historyUrl = Route::has('patient.history.index') ? route('patient.history.index') : url('/riwayat');
    $publicHomeUrl = Route::has('public.home') ? route('public.home') : url('/puskesmas');
    $logoutUrl = Route::has('patient.logout') ? route('patient.logout') : url('/logout');

    $scheduleStatus = isset($schedule) && is_object($schedule) ? ($schedule->status ?? null) : null;

    // Jadwal selesai dan dibatalkan termasuk riwayat.
    $isPastSchedule = in_array($scheduleStatus, ['completed', 'cancelled'], true);

    $isDashboardActive = request()->routeIs('patient.dashboard') || request()->is('/');
    $isSchedulesActive = request()->routeIs('patient.schedules.index')
        || request()->is('jadwal*')
        || (request()->routeIs('patient.schedules.show') && ! $isPastSchedule);
    $isHistoryActive = request()->routeIs('patient.history.*')
        || request()->is('riwayat*')
        || (request()->routeIs('patient.schedules.show') && $isPastSchedule);

    $navItems = [
        ['label' => 'Beranda', 'url' => $dashboardUrl, 'icon' => 'bi-house-door', 'active' => $isDashboardActive],
        ['label' => 'Jadwal Kontrol', 'url' => $schedulesUrl, 'icon' => 'bi-calendar', 'active' => $isSchedulesActive],
        ['label' => 'Riwayat Kontrol', 'url' => $historyUrl, 'icon' => 'bi-clock-history', 'active' => $isHistoryActive],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="PULIH — Portal Website Jadwal dan Riwayat Kontrol Pasien Penyakit Tidak Menular (PTM)">

    <title>@hasSection('title')@yield('title') — PULIH @else{{ $title ?? 'PULIH — Portal Pasien' }}@endif</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('head')
</head>
<body>
    <a href="#main-content" class="pulih-skip-link">Lewati ke konten utama</a>

    <div class="pulih-shell">
        <x-app-header id="patientMobileDrawer" :home="$dashboardUrl" subtitle="Portal Pasien" :items="$navItems"
            :name="$patientName" role="Profil Pasien" :initials="$patientInitials"
            profile="patientProfileModal" :logout="$logoutUrl" />

        {{-- ==============================================================
             KONTEN UTAMA PORTAL PASIEN (max-width: 1200px)
             ============================================================== --}}
        <main id="main-content" class="pulih-main">
            <div class="pulih-container">
                @if (session('success') || session('status'))
                    <div class="pulih-card p-3 mb-4 border-success-subtle d-flex align-items-center justify-content-between gap-3" role="status">
                        <div class="d-flex align-items-center gap-3">
                            <span class="pulih-icon-badge pulih-badge-success">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            </span>
                            <div class="fw-semibold pulih-text-primary">
                                {{ session('success') ?? session('status') }}
                            </div>
                        </div>
                        <button type="button" class="btn-close pulih-touch-target" data-bs-dismiss="alert" onclick="this.closest('[role=status]').remove()" aria-label="Tutup pesan"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="pulih-card p-3 mb-4 border-danger-subtle d-flex align-items-center justify-content-between gap-3" role="alert">
                        <div class="d-flex align-items-center gap-3">
                            <span class="pulih-icon-badge pulih-badge-danger">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                            </span>
                            <div class="fw-semibold pulih-text-primary">
                                {{ session('error') }}
                            </div>
                        </div>
                        <button type="button" class="btn-close pulih-touch-target" onclick="this.closest('[role=alert]').remove()" aria-label="Tutup peringatan"></button>
                    </div>
                @endif

                @yield('content')
                {{ $slot ?? '' }}
            </div>
        </main>

        {{-- Footer Ringkas Portal Website --}}
        <footer class="pulih-footer">
            <div class="pulih-container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-envelope-check-fill text-primary" aria-hidden="true"></i>
                    <span>Pengingat jadwal kontrol dikirimkan langsung ke email terdaftar Anda.</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <a href="{{ $publicHomeUrl }}" class="pk-text-link small">
                        <i class="bi bi-globe2" aria-hidden="true"></i>
                        <span>Website Puskesmas PULIH</span>
                    </a>
                    <span class="fw-semibold pulih-text-primary">
                        &copy; {{ date('Y') }} PULIH
                    </span>
                </div>
            </div>
        </footer>
    </div>

    {{-- Modal Profil Pasien (Read-Only sesuai BR-02 & BR-05) --}}
        <div
            class="modal fade"
            id="patientProfileModal"
            tabindex="-1"
            aria-labelledby="patientProfileModalLabel"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content pulih-modal-content">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <div class="d-flex align-items-center gap-3">
                            <span class="pulih-avatar-circle pulih-avatar-circle--lg">{{ $patientInitials }}</span>
                            <div>
                                <h2 class="h5 mb-1 fw-bold" id="patientProfileModalLabel">Profil Pasien</h2>
                                <p class="mb-0 pulih-text-secondary small">Data registrasi fasilitas kesehatan</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="pulih-offcanvas-close ms-auto"
                            data-bs-dismiss="modal"
                            aria-label="Tutup profil pasien"
                        >
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="d-flex flex-column gap-3">
                            <div class="pulih-profile-detail-item">
                                <div class="small fw-semibold pulih-text-secondary mb-1">Nama Lengkap</div>
                                <div class="fw-bold pulih-text-primary">{{ $patientName }}</div>
                            </div>

                            @if ($patientBirthDate)
                                <div class="pulih-profile-detail-item">
                                    <div class="small fw-semibold pulih-text-secondary mb-1">Tanggal Lahir</div>
                                    <div class="fw-bold pulih-text-primary pulih-font-readable">{{ $patientBirthDate }}</div>
                                </div>
                            @endif

                            <div class="pulih-profile-detail-item">
                                <div class="small fw-semibold pulih-text-secondary mb-1">Email Penerima Pengingat</div>
                                <div class="fw-bold pulih-text-primary text-break">
                                    {{ $patientEmail ?: 'Terdaftar di administrasi faskes' }}
                                </div>
                            </div>

                            @if ($patientPhone)
                                <div class="pulih-profile-detail-item">
                                    <div class="small fw-semibold pulih-text-secondary mb-1">Nomor Telepon</div>
                                    <div class="fw-bold pulih-text-primary pulih-font-readable">{{ $patientPhone }}</div>
                                </div>
                            @endif

                            @if ($patientAddress)
                                <div class="pulih-profile-detail-item">
                                    <div class="small fw-semibold pulih-text-secondary mb-1">Alamat</div>
                                    <div class="fw-semibold pulih-text-primary">{{ $patientAddress }}</div>
                                </div>
                            @endif
                        </div>

                        <div class="mt-3 p-3 rounded-4 d-flex align-items-start gap-2 pulih-badge-indigo">
                            <i class="bi bi-info-circle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                            <div class="small fw-medium">
                                Apabila terdapat perubahan data diri atau alamat email pengingat, silakan hubungi petugas administrasi saat kunjungan kontrol.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0 pb-4 px-4 flex-nowrap">
                        <button type="button" class="btn-pulih-soft flex-fill" data-bs-dismiss="modal">Tutup</button>
                        <form method="POST" action="{{ $logoutUrl }}" class="flex-fill">
                            @csrf
                            <button type="submit" class="pulih-drawer-logout-btn">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
