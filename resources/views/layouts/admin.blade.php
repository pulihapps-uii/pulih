@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;

    $resolvedAdmin = $admin ?? null;
    if (! $resolvedAdmin && config('auth.guards.admin')) {
        $resolvedAdmin = auth('admin')->user();
    }
    if (! $resolvedAdmin) {
        $resolvedAdmin = auth()->user();
    }

    $adminName = trim((string) ($resolvedAdmin?->nama ?? $resolvedAdmin?->name ?? 'Petugas Administrasi'));
    if ($adminName === '') {
        $adminName = 'Petugas Administrasi';
    }

    $adminEmail = trim((string) ($resolvedAdmin?->email ?? 'admin@faskes.go.id'));
    $adminAvatar = $resolvedAdmin?->avatar ?? null;

    $nameParts = array_values(array_filter(
        preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $adminName) ?? '') ?: []
    ));

    if (count($nameParts) >= 2) {
        $adminInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1));
    } elseif (count($nameParts) === 1) {
        $adminInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
    } else {
        $adminInitials = 'AD';
    }

    $dashboardUrl = Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin');
    $patientsUrl = Route::has('admin.patients.index') ? route('admin.patients.index') : url('/admin/patients');
    $schedulesUrl = Route::has('admin.schedules.index') ? route('admin.schedules.index') : url('/admin/schedules');
    $remindersUrl = Route::has('admin.reminders.index') ? route('admin.reminders.index') : url('/admin/reminders');
    $logoutUrl = Route::has('admin.logout') ? route('admin.logout') : url('/admin/logout');
    $publicHomeUrl = Route::has('public.home') ? route('public.home') : url('/puskesmas');

    $isDashboardActive = request()->routeIs('admin.dashboard') || request()->is('admin');
    $isPatientsActive = request()->routeIs('admin.patients.*') || request()->is('admin/patients*');
    $isSchedulesActive = request()->routeIs('admin.schedules.*') || request()->is('admin/schedules*');
    $isRemindersActive = request()->routeIs('admin.reminders.*') || request()->is('admin/reminders*');

    $todayFormatted = Carbon::now()->locale('id')->translatedFormat('l, d F Y');

    $navItems = [
        [
            'label' => 'Dashboard',
            'url' => $dashboardUrl,
            'icon' => 'bi-grid-1x2-fill',
            'active' => $isDashboardActive,
        ],
        [
            'label' => 'Data & Registrasi Pasien',
            'url' => $patientsUrl,
            'icon' => 'bi-people-fill',
            'active' => $isPatientsActive,
        ],
        [
            'label' => 'Jadwal & Riwayat Kontrol',
            'url' => $schedulesUrl,
            'icon' => 'bi-calendar2-check-fill',
            'active' => $isSchedulesActive,
        ],
        [
            'label' => 'Kirim Reminder Email',
            'url' => $remindersUrl,
            'icon' => 'bi-envelope-paper-heart-fill',
            'active' => $isRemindersActive,
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="PULIH — Panel Administrasi Fasilitas Kesehatan untuk Registrasi Pasien, Jadwal Kontrol, dan Pengiriman Email Reminder.">

    <title>@hasSection('title')@yield('title') — Admin PULIH @else{{ $title ?? 'Panel Administrasi — PULIH' }}@endif</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('head')
</head>
<body class="pulih-admin-body">
    <a href="#admin-main-content" class="pulih-skip-link">Lewati ke konten utama</a>

    {{-- ==================================================================
         TOPBAR MOBILE (< 992px): Hamburger Kiri Atas -> Offcanvas + Avatar Kanan
         ================================================================== --}}
    <header class="pulih-topbar d-lg-none">
        <div class="container-fluid px-3">
            <div class="pulih-topbar-mobile">
                <div class="d-flex align-items-center gap-2">
                    <button
                        type="button"
                        class="pulih-hamburger-btn"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#adminMobileDrawer"
                        aria-controls="adminMobileDrawer"
                        aria-label="Buka menu navigasi administrasi"
                    >
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="4" y1="6" x2="20" y2="6"></line>
                            <line x1="4" y1="12" x2="20" y2="12"></line>
                            <line x1="4" y1="18" x2="20" y2="18"></line>
                        </svg>
                    </button>

                    <a href="{{ $dashboardUrl }}" class="pulih-brand ms-1" aria-label="Dashboard Admin PULIH">
                        <span class="pulih-brand-mark" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                                <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                            </svg>
                        </span>
                        <span class="pulih-brand-text">
                            <span class="pulih-brand-title">PULIH</span>
                            <span class="pulih-brand-subtitle">Admin Faskes</span>
                        </span>
                    </a>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if ($adminAvatar)
                        <img
                            src="{{ $adminAvatar }}"
                            alt="{{ $adminName }}"
                            class="pulih-admin-avatar-img"
                            referrerpolicy="no-referrer"
                        >
                    @else
                        <span class="pulih-avatar-circle pulih-avatar-circle--mobile" title="{{ $adminName }}">
                            {{ $adminInitials }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </header>

    {{-- ==================================================================
         OFFCANVAS SIDEBAR DRAWER MOBILE (< 992px)
         ================================================================== --}}
    <div
        class="offcanvas offcanvas-start pulih-offcanvas d-lg-none"
        tabindex="-1"
        id="adminMobileDrawer"
        aria-labelledby="adminMobileDrawerLabel"
    >
        <div class="offcanvas-header">
            <div class="pulih-brand" id="adminMobileDrawerLabel">
                <span class="pulih-brand-mark" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                        <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                    </svg>
                </span>
                <span class="pulih-brand-text">
                    <span class="pulih-brand-title">PULIH</span>
                    <span class="pulih-brand-subtitle">Panel Administrasi Faskes</span>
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
            <div class="pulih-drawer-patient-card">
                @if ($adminAvatar)
                    <img
                        src="{{ $adminAvatar }}"
                        alt="{{ $adminName }}"
                        class="pulih-admin-avatar-img pulih-admin-avatar-img--lg"
                        referrerpolicy="no-referrer"
                    >
                @else
                    <span class="pulih-avatar-circle pulih-avatar-circle--lg">{{ $adminInitials }}</span>
                @endif
                <div class="min-w-0">
                    <div class="fw-bold text-truncate pulih-text-primary">{{ $adminName }}</div>
                    <div class="small text-truncate pulih-text-secondary">{{ $adminEmail }}</div>
                </div>
            </div>

            <nav aria-label="Menu administrasi mobile" class="pulih-drawer-nav">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['url'] }}"
                        class="pulih-drawer-link {{ $item['active'] ? 'is-active' : '' }}"
                        @if ($item['active']) aria-current="page" @endif
                    >
                        <span class="pulih-drawer-link-icon">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="pulih-drawer-footer">
                <form method="POST" action="{{ $logoutUrl }}" class="m-0">
                    @csrf
                    <button type="submit" class="pulih-drawer-logout-btn">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span>Keluar dari Panel Admin</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ==================================================================
         STRUKTUR UTAMA DESKTOP (SIDEBAR KIRI TETAP >= 992px + AREA KONTEN)
         ================================================================== --}}
    <div class="pulih-admin-layout">
        {{-- Sidebar Kiri Tetap Desktop (>= 992px) --}}
        <aside class="pulih-admin-sidebar d-none d-lg-flex" aria-label="Navigasi panel administrasi">
            <div class="pulih-admin-sidebar-brand">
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
            </div>

            <div class="pulih-admin-sidebar-section-label">MENU UTAMA</div>

            <nav class="pulih-admin-sidebar-nav" aria-label="Menu utama admin">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['url'] }}"
                        class="pulih-admin-nav-item {{ $item['active'] ? 'is-active' : '' }}"
                        @if ($item['active']) aria-current="page" @endif
                    >
                        <span class="pulih-admin-nav-icon" aria-hidden="true">
                            <i class="bi {{ $item['icon'] }}"></i>
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="pulih-admin-sidebar-footer">
                <div class="pulih-admin-profile-box">
                    @if ($adminAvatar)
                        <img
                            src="{{ $adminAvatar }}"
                            alt="{{ $adminName }}"
                            class="pulih-admin-avatar-img"
                            referrerpolicy="no-referrer"
                        >
                    @else
                        <span class="pulih-avatar-circle">{{ $adminInitials }}</span>
                    @endif
                    <div class="min-w-0 flex-grow-1">
                        <div class="pulih-admin-profile-name text-truncate">{{ $adminName }}</div>
                        <div class="pulih-admin-profile-email text-truncate" title="{{ $adminEmail }}">{{ $adminEmail }}</div>
                    </div>
                </div>

                <form method="POST" action="{{ $logoutUrl }}" class="m-0">
                    @csrf
                    <button type="submit" class="pulih-drawer-logout-btn w-100">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Area Konten Utama Panel Admin --}}
        <div class="pulih-admin-workspace">
            {{-- Header Bar Atas Desktop --}}
            <div class="pulih-admin-desktop-header d-none d-lg-flex">
                <div class="pulih-admin-content-container d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-2 pulih-text-secondary">
                        <i class="bi bi-calendar3 text-primary" aria-hidden="true"></i>
                        <span class="fw-semibold pulih-font-readable">{{ $todayFormatted }}</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="pulih-pill-badge pulih-badge-indigo">
                            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                            <span>Akses Resmi Layanan Kesehatan</span>
                        </span>
                    </div>
                </div>
            </div>

            <main id="admin-main-content" class="pulih-admin-main">
                <div class="pulih-admin-content-container">
                    @if (session('success') || session('status'))
                        <div class="pulih-card p-3 mb-4 border-success-subtle d-flex align-items-center justify-content-between gap-3" role="status">
                            <div class="d-flex align-items-center gap-3">
                                <span class="pulih-icon-badge pulih-badge-success pulih-icon-badge--sm">
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                </span>
                                <div class="fw-semibold pulih-text-primary">
                                    {{ session('success') ?? session('status') }}
                                </div>
                            </div>
                            <button type="button" class="btn-close pulih-touch-target" onclick="this.closest('[role=status]').remove()" aria-label="Tutup pesan"></button>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="pulih-card p-3 mb-4 border-warning-subtle d-flex align-items-center justify-content-between gap-3" role="alert">
                            <div class="d-flex align-items-center gap-3">
                                <span class="pulih-icon-badge pulih-badge-warning pulih-icon-badge--sm">
                                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                </span>
                                <div class="fw-semibold pulih-text-primary">
                                    {{ session('warning') }}
                                </div>
                            </div>
                            <button type="button" class="btn-close pulih-touch-target" onclick="this.closest('[role=alert]').remove()" aria-label="Tutup peringatan"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="pulih-card p-3 mb-4 border-danger-subtle d-flex align-items-center justify-content-between gap-3" role="alert">
                            <div class="d-flex align-items-center gap-3">
                                <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                </span>
                                <div class="fw-semibold pulih-text-primary">
                                    {{ session('error') }}
                                </div>
                            </div>
                            <button type="button" class="btn-close pulih-touch-target" onclick="this.closest('[role=alert]').remove()" aria-label="Tutup pesan kesalahan"></button>
                        </div>
                    @endif

                    @yield('content')
                    {{ $slot ?? '' }}
                </div>
            </main>

            <footer class="pulih-footer">
                <div class="pulih-admin-content-container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-hospital text-primary" aria-hidden="true"></i>
                        <span>Panel Administrasi PULIH — UPTD Puskesmas Sukamaju</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <a href="{{ $publicHomeUrl }}" class="pk-text-link small">
                            <i class="bi bi-globe2" aria-hidden="true"></i>
                            <span>Website Puskesmas</span>
                        </a>
                        <span class="fw-semibold pulih-text-primary">
                            &copy; {{ date('Y') }} PULIH
                        </span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
