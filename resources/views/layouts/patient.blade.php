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
    $hasProfileRoute = Route::has('patient.profile');
    $profileUrl = $hasProfileRoute ? route('patient.profile') : '#patientProfileModal';
    $logoutUrl = Route::has('patient.logout') ? route('patient.logout') : url('/logout');

    $scheduleStatus = isset($schedule) && is_object($schedule) ? ($schedule->status ?? null) : null;

    $isDashboardActive = request()->routeIs('patient.dashboard') || request()->is('/');
    $isSchedulesActive = request()->routeIs('patient.schedules.index')
        || request()->is('jadwal*')
        || (request()->routeIs('patient.schedules.show') && $scheduleStatus !== 'completed');
    $isHistoryActive = request()->routeIs('patient.history.*')
        || request()->is('riwayat*')
        || (request()->routeIs('patient.schedules.show') && $scheduleStatus === 'completed');
    $isProfileActive = request()->routeIs('patient.profile*');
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
        {{-- ==============================================================
             TOP HEADER & NAVBAR WEBSITE RESPONSIF (TANPA BOTTOM NAV BAR)
             - Mobile (< 992px): Hamburger di kiri atas -> Offcanvas + Avatar di kanan atas
             - Desktop (>= 992px): Logo di kiri, Menu di tengah, Profil & Keluar di kanan
             ============================================================== --}}
        <header class="pulih-topbar">
            <div class="pulih-container">
                {{-- Tampilan Mobile (< 992px) --}}
                <div class="pulih-topbar-mobile d-flex d-lg-none">
                    <div class="d-flex align-items-center gap-2">
                        <button
                            type="button"
                            class="pulih-hamburger-btn"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#patientMobileDrawer"
                            aria-controls="patientMobileDrawer"
                            aria-label="Buka menu navigasi"
                        >
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="4" y1="6" x2="20" y2="6"></line>
                                <line x1="4" y1="12" x2="20" y2="12"></line>
                                <line x1="4" y1="18" x2="20" y2="18"></line>
                            </svg>
                        </button>

                        <a href="{{ $dashboardUrl }}" class="pulih-brand ms-1" aria-label="Beranda PULIH">
                            <span class="pulih-brand-mark" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                                    <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                                </svg>
                            </span>
                            <span class="pulih-brand-text">
                                <span class="pulih-brand-title">PULIH</span>
                            </span>
                        </a>
                    </div>

                    @if ($hasProfileRoute)
                        <a
                            href="{{ $profileUrl }}"
                            class="pulih-avatar-btn"
                            aria-label="Profil {{ $patientName }}"
                            title="{{ $patientName }}"
                        >
                            <span class="pulih-avatar-circle pulih-avatar-circle--mobile">{{ $patientInitials }}</span>
                        </a>
                    @else
                        <button
                            type="button"
                            class="pulih-avatar-btn"
                            data-bs-toggle="modal"
                            data-bs-target="#patientProfileModal"
                            aria-label="Buka profil {{ $patientName }}"
                            title="{{ $patientName }}"
                        >
                            <span class="pulih-avatar-circle pulih-avatar-circle--mobile">{{ $patientInitials }}</span>
                        </button>
                    @endif
                </div>

                {{-- Tampilan Desktop (>= 992px) --}}
                <div class="pulih-topbar-desktop d-none d-lg-flex">
                    {{-- Kiri: Logo PULIH --}}
                    <a href="{{ $dashboardUrl }}" class="pulih-brand">
                        <span class="pulih-brand-mark" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                                <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                            </svg>
                        </span>
                        <span class="pulih-brand-text">
                            <span class="pulih-brand-title">PULIH</span>
                            <span class="pulih-brand-subtitle">UPTD Puskesmas Sukamaju</span>
                        </span>
                    </a>

                    {{-- Tengah: Navigasi Utama --}}
                    <nav aria-label="Navigasi utama portal pasien">
                        <div class="pulih-desktop-nav">
                            <a
                                href="{{ $dashboardUrl }}"
                                class="pulih-nav-link {{ $isDashboardActive ? 'is-active' : '' }}"
                                @if ($isDashboardActive) aria-current="page" @endif
                            >
                                <i class="bi bi-house-door-fill" aria-hidden="true"></i>
                                <span>Beranda</span>
                            </a>

                            <a
                                href="{{ $schedulesUrl }}"
                                class="pulih-nav-link {{ $isSchedulesActive ? 'is-active' : '' }}"
                                @if ($isSchedulesActive) aria-current="page" @endif
                            >
                                <i class="bi bi-calendar2-week-fill" aria-hidden="true"></i>
                                <span>Jadwal Kontrol</span>
                            </a>

                            <a
                                href="{{ $historyUrl }}"
                                class="pulih-nav-link {{ $isHistoryActive ? 'is-active' : '' }}"
                                @if ($isHistoryActive) aria-current="page" @endif
                            >
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                <span>Riwayat Kontrol</span>
                            </a>
                        </div>
                    </nav>

                    {{-- Kanan: Profil Pasien & Tombol Keluar --}}
                    <div class="d-flex align-items-center gap-2">
                        @if ($hasProfileRoute)
                            <a
                                href="{{ $profileUrl }}"
                                class="pulih-avatar-btn pulih-avatar-btn--desktop"
                                aria-label="Profil {{ $patientName }}"
                            >
                                <span class="pulih-avatar-circle">{{ $patientInitials }}</span>
                                <span class="pulih-profile-meta">
                                    <span class="pulih-profile-name">{{ $patientName }}</span>
                                    <span class="pulih-profile-role">Profil Pasien</span>
                                </span>
                            </a>
                        @else
                            <button
                                type="button"
                                class="pulih-avatar-btn pulih-avatar-btn--desktop"
                                data-bs-toggle="modal"
                                data-bs-target="#patientProfileModal"
                                aria-label="Buka profil {{ $patientName }}"
                            >
                                <span class="pulih-avatar-circle">{{ $patientInitials }}</span>
                                <span class="pulih-profile-meta">
                                    <span class="pulih-profile-name">{{ $patientName }}</span>
                                    <span class="pulih-profile-role">Profil Pasien</span>
                                </span>
                            </button>
                        @endif

                        <form method="POST" action="{{ $logoutUrl }}" class="m-0">
                            @csrf
                            <button type="submit" class="pulih-logout-btn">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- ==============================================================
             BOOTSTRAP 5 OFFCANVAS DRAWER (MENU HAMBURGER MOBILE < 992px)
             Menu: Beranda, Jadwal Kontrol, Riwayat Kontrol, Profil, Keluar
             ============================================================== --}}
        <div
            class="offcanvas offcanvas-start pulih-offcanvas d-lg-none"
            tabindex="-1"
            id="patientMobileDrawer"
            aria-labelledby="patientMobileDrawerLabel"
        >
            <div class="offcanvas-header">
                <div class="pulih-brand" id="patientMobileDrawerLabel">
                    <span class="pulih-brand-mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                            <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                        </svg>
                    </span>
                    <span class="pulih-brand-text">
                        <span class="pulih-brand-title">PULIH</span>
                        <span class="pulih-brand-subtitle">Menu Portal Pasien</span>
                    </span>
                </div>

                <button
                    type="button"
                    class="pulih-offcanvas-close"
                    data-bs-dismiss="offcanvas"
                    aria-label="Tutup menu navigasi"
                >
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <div class="offcanvas-body d-flex flex-column p-3">
                {{-- Ringkasan Identitas Pasien --}}
                <div class="pulih-drawer-patient-card">
                    <span class="pulih-avatar-circle pulih-avatar-circle--lg">{{ $patientInitials }}</span>
                    <div class="min-w-0">
                        <div class="fw-bold text-truncate pulih-text-primary">{{ $patientName }}</div>
                        @if ($patientEmail)
                            <div class="small text-truncate pulih-text-secondary">{{ $patientEmail }}</div>
                        @elseif ($patientBirthDate)
                            <div class="small pulih-text-secondary pulih-font-readable">{{ $patientBirthDate }}</div>
                        @else
                            <div class="small pulih-text-secondary">Akun Pasien Aktif</div>
                        @endif
                    </div>
                </div>

                {{-- Daftar Navigasi Drawer Mobile --}}
                <nav aria-label="Menu navigasi mobile" class="pulih-drawer-nav">
                    <a
                        href="{{ $dashboardUrl }}"
                        class="pulih-drawer-link {{ $isDashboardActive ? 'is-active' : '' }}"
                        @if ($isDashboardActive) aria-current="page" @endif
                    >
                        <span class="pulih-drawer-link-icon">
                            <i class="bi bi-house-door-fill" aria-hidden="true"></i>
                        </span>
                        <span>Beranda</span>
                    </a>

                    <a
                        href="{{ $schedulesUrl }}"
                        class="pulih-drawer-link {{ $isSchedulesActive ? 'is-active' : '' }}"
                        @if ($isSchedulesActive) aria-current="page" @endif
                    >
                        <span class="pulih-drawer-link-icon">
                            <i class="bi bi-calendar2-week-fill" aria-hidden="true"></i>
                        </span>
                        <span>Jadwal Kontrol</span>
                    </a>

                    <a
                        href="{{ $historyUrl }}"
                        class="pulih-drawer-link {{ $isHistoryActive ? 'is-active' : '' }}"
                        @if ($isHistoryActive) aria-current="page" @endif
                    >
                        <span class="pulih-drawer-link-icon pulih-drawer-link-icon--pink">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                        </span>
                        <span>Riwayat Kontrol</span>
                    </a>

                    @if ($hasProfileRoute)
                        <a
                            href="{{ $profileUrl }}"
                            class="pulih-drawer-link {{ $isProfileActive ? 'is-active' : '' }}"
                            @if ($isProfileActive) aria-current="page" @endif
                        >
                            <span class="pulih-drawer-link-icon">
                                <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
                            </span>
                            <span>Profil</span>
                        </a>
                    @else
                        <button
                            type="button"
                            class="pulih-drawer-link {{ $isProfileActive ? 'is-active' : '' }}"
                            data-pulih-modal-from-offcanvas="#patientProfileModal"
                        >
                            <span class="pulih-drawer-link-icon">
                                <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
                            </span>
                            <span>Profil</span>
                        </button>
                    @endif
                </nav>

                {{-- Tombol Keluar di Bagian Bawah Drawer --}}
                <div class="pulih-drawer-footer">
                    <form method="POST" action="{{ $logoutUrl }}" class="m-0">
                        @csrf
                        <button type="submit" class="pulih-drawer-logout-btn">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            <span>Keluar dari Akun</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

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
                        <i class="bi bi-hospital" aria-hidden="true"></i>
                        <span>Website UPTD Puskesmas Sukamaju</span>
                    </a>
                    <span class="fw-semibold pulih-text-primary">
                        &copy; {{ date('Y') }} PULIH
                    </span>
                </div>
            </div>
        </footer>
    </div>

    {{-- Modal Profil Pasien (Read-Only sesuai BR-02 & BR-05) --}}
    @unless ($hasProfileRoute)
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

                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn-pulih-soft w-100" data-bs-dismiss="modal">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endunless

    @stack('modals')
    @stack('scripts')
</body>
</html>
