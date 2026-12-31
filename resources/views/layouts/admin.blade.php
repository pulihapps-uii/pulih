@php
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

    // Permintaan ganti/batal jadwal dari pasien yang belum diputuskan.
    $pendingRequests = \App\Models\ScheduleChangeRequest::query()->pending()->count();

    $navItems = [
        [
            'label' => 'Dashboard',
            'url' => $dashboardUrl,
            'icon' => 'bi-grid',
            'active' => $isDashboardActive,
        ],
        [
            'label' => 'Data Pasien',
            'url' => $patientsUrl,
            'icon' => 'bi-people',
            'active' => $isPatientsActive,
        ],
        [
            'label' => 'Jadwal Kontrol',
            'badge' => $pendingRequests,
            'url' => $schedulesUrl,
            'icon' => 'bi-calendar',
            'active' => $isSchedulesActive,
        ],
        [
            'label' => 'Reminder Email',
            'url' => $remindersUrl,
            'icon' => 'bi-envelope',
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

    <div class="pulih-shell">
        <x-app-header id="adminMobileDrawer" :home="$dashboardUrl" subtitle="Petugas Administrasi" :items="$navItems"
            :name="$adminName" role="Profil Petugas" :initials="$adminInitials" :avatar="$adminAvatar"
            profile="adminProfileModal" :logout="$logoutUrl" />

        <main id="admin-main-content" class="pulih-main">
            <div class="pulih-container">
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
            <div class="pulih-container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-hospital text-primary" aria-hidden="true"></i>
                    <span>Panel Administrasi PULIH — Puskesmas PULIH</span>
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

    {{-- Modal Profil Petugas, susunannya sama dengan profil pasien --}}
    <div class="modal fade" id="adminProfileModal" tabindex="-1" aria-labelledby="adminProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content pulih-modal-content">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <div class="d-flex align-items-center gap-3">
                        @if ($adminAvatar)
                            <img src="{{ $adminAvatar }}" alt="" class="pulih-admin-avatar-img pulih-admin-avatar-img--lg" referrerpolicy="no-referrer">
                        @else
                            <span class="pulih-avatar-circle pulih-avatar-circle--lg">{{ $adminInitials }}</span>
                        @endif
                        <div>
                            <h2 class="h5 mb-1 fw-bold" id="adminProfileModalLabel">Profil Petugas</h2>
                            <p class="mb-0 pulih-text-secondary small">Akun petugas administrasi</p>
                        </div>
                    </div>
                    <button type="button" class="pulih-offcanvas-close ms-auto" data-bs-dismiss="modal" aria-label="Tutup profil petugas">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="modal-body p-4">
                    <div class="d-flex flex-column gap-3">
                        <div class="pulih-profile-detail-item">
                            <div class="small fw-semibold pulih-text-secondary mb-1">Nama</div>
                            <div class="fw-bold pulih-text-primary">{{ $adminName }}</div>
                        </div>
                        <div class="pulih-profile-detail-item">
                            <div class="small fw-semibold pulih-text-secondary mb-1">Email</div>
                            <div class="fw-bold pulih-text-primary text-break">{{ $adminEmail }}</div>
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
