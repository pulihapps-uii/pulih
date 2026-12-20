@php
    use Illuminate\Support\Facades\Route;

    $homeUrl = Route::has('public.home') ? route('public.home') : url('/puskesmas');
    $profileUrl = Route::has('public.profile') ? route('public.profile') : url('/profil');
    $servicesUrl = Route::has('public.services') ? route('public.services') : url('/layanan');
    $newsUrl = Route::has('public.news') ? route('public.news') : url('/berita');
    $contactUrl = Route::has('public.contact') ? route('public.contact') : url('/kontak');

    $patientLoginUrl = Route::has('patient.login') ? route('patient.login') : url('/login');
    $adminLoginUrl = Route::has('admin.login') ? route('admin.login') : url('/admin/login');

    $activePage = $activeNav ?? '';
    $isHomeActive = $activePage === 'home' || request()->routeIs('public.home') || request()->is('puskesmas');
    $isProfileActive = $activePage === 'profile' || request()->routeIs('public.profile') || request()->is('profil*');
    $isServicesActive = $activePage === 'services' || request()->routeIs('public.services') || request()->is('layanan*');
    $isNewsActive = $activePage === 'news' || request()->routeIs('public.news') || request()->is('berita*');
    $isContactActive = $activePage === 'contact' || request()->routeIs('public.contact') || request()->is('kontak*');

    $navItems = [
        ['label' => 'Beranda', 'url' => $homeUrl, 'icon' => 'bi-house-door-fill', 'active' => $isHomeActive],
        ['label' => 'Profil', 'url' => $profileUrl, 'icon' => 'bi-building-fill', 'active' => $isProfileActive],
        ['label' => 'Layanan', 'url' => $servicesUrl, 'icon' => 'bi-heart-pulse-fill', 'active' => $isServicesActive],
        ['label' => 'Berita & Info', 'url' => $newsUrl, 'icon' => 'bi-newspaper', 'active' => $isNewsActive],
        ['label' => 'Kontak', 'url' => $contactUrl, 'icon' => 'bi-geo-alt-fill', 'active' => $isContactActive],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Website resmi informasi profil, layanan kesehatan, jadwal pelayanan, berita, dan kontak UPTD Puskesmas Sukamaju terintegrasi dengan Portal Pasien PULIH.')">

    <title>@hasSection('title')@yield('title') — UPTD Puskesmas Sukamaju @else{{ $title ?? 'UPTD Puskesmas Sukamaju — Layanan Kesehatan Masyarakat' }}@endif</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('head')
</head>
<body class="pk-body">
    <a href="#public-main-content" class="pulih-skip-link">Lewati ke konten utama</a>

    <div class="pulih-shell">
        {{-- Top Utility Strip (Desktop >= 992px) --}}
        <div class="pk-utility-bar d-none d-lg-block">
            <div class="pulih-container">
                <div class="pk-utility-inner">
                    <div class="d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center gap-2">
                            <i class="bi bi-hospital-fill" aria-hidden="true"></i>
                            <span>Fasilitas Pelayanan Kesehatan Tingkat Pertama — UPTD Puskesmas Sukamaju</span>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-4">
                        <a href="{{ $patientLoginUrl }}" class="pk-utility-link">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                            <span>Portal Pasien PULIH</span>
                        </a>
                        <a href="{{ $adminLoginUrl }}" class="pk-utility-link">
                            <i class="bi bi-shield-lock" aria-hidden="true"></i>
                            <span>Panel Petugas</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Public Navbar --}}
        <header class="pk-header">
            <div class="pulih-container">
                <div class="pk-header-inner">
                    {{-- Kiri: Hamburger (Mobile) + Identitas UPTD Puskesmas Sukamaju --}}
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <button
                            type="button"
                            class="pulih-hamburger-btn d-lg-none"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#publicMobileDrawer"
                            aria-controls="publicMobileDrawer"
                            aria-label="Buka menu navigasi website"
                        >
                            <i class="bi bi-list fs-4" aria-hidden="true"></i>
                        </button>

                        <a href="{{ $homeUrl }}" class="pulih-brand min-w-0" aria-label="Beranda UPTD Puskesmas Sukamaju">
                            <span class="pulih-brand-mark" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                                    <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                                </svg>
                            </span>
                            <span class="pulih-brand-text min-w-0">
                                <span class="pulih-brand-title text-truncate">UPTD Puskesmas Sukamaju</span>
                                <span class="pulih-brand-subtitle text-truncate">Sistem Layanan &amp; Portal PULIH</span>
                            </span>
                        </a>
                    </div>

                    {{-- Tengah: Navigasi Utama Desktop --}}
                    <nav class="d-none d-lg-block" aria-label="Navigasi utama UPTD Puskesmas Sukamaju">
                        <div class="pk-nav">
                            @foreach ($navItems as $item)
                                <a
                                    href="{{ $item['url'] }}"
                                    class="pk-nav-link {{ $item['active'] ? 'is-active' : '' }}"
                                    @if ($item['active']) aria-current="page" @endif
                                >
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </nav>

                    {{-- Kanan: Akses Portal Pasien --}}
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <a href="{{ $patientLoginUrl }}" class="btn-pulih-primary d-none d-sm-inline-flex">
                            <i class="bi bi-person-check-fill" aria-hidden="true"></i>
                            <span>Portal Pasien</span>
                        </a>
                        <a
                            href="{{ $patientLoginUrl }}"
                            class="btn-pulih-primary d-inline-flex d-sm-none px-3"
                            aria-label="Masuk Portal Pasien PULIH"
                            title="Portal Pasien PULIH"
                        >
                            <i class="bi bi-person-check-fill" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </header>

        {{-- Mobile Offcanvas Drawer (< 992px) --}}
        <div
            class="offcanvas offcanvas-start pulih-offcanvas d-lg-none"
            tabindex="-1"
            id="publicMobileDrawer"
            aria-labelledby="publicMobileDrawerLabel"
        >
            <div class="offcanvas-header">
                <div class="pulih-brand min-w-0" id="publicMobileDrawerLabel">
                    <span class="pulih-brand-mark" aria-hidden="true">
                        <i class="bi bi-hospital-fill fs-5"></i>
                    </span>
                    <span class="pulih-brand-text min-w-0">
                        <span class="pulih-brand-title fs-6 text-truncate">UPTD Puskesmas Sukamaju</span>
                        <span class="pulih-brand-subtitle">Menu Navigasi</span>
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
                <nav class="pulih-drawer-nav" aria-label="Menu navigasi mobile">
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

                <div class="pulih-drawer-footer d-flex flex-column gap-2">
                    <a href="{{ $patientLoginUrl }}" class="btn-pulih-primary w-100">
                        <i class="bi bi-calendar2-check-fill" aria-hidden="true"></i>
                        <span>Masuk Portal Pasien PULIH</span>
                    </a>
                    <a href="{{ $adminLoginUrl }}" class="btn-pulih-secondary w-100">
                        <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                        <span>Panel Administrasi Petugas</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Main Content --}}
        <main id="public-main-content" class="flex-grow-1">
            @yield('content')
            {{ $slot ?? '' }}
        </main>

        {{-- Public Footer --}}
        <footer class="pk-footer">
            <div class="pulih-container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="pulih-brand-mark" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                                    <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                                </svg>
                            </span>
                            <div>
                                <div class="fw-bold fs-5 text-white">UPTD Puskesmas Sukamaju</div>
                                <div class="small text-white-50">Pelayanan Kesehatan Masyarakat</div>
                            </div>
                        </div>
                        <p class="mb-3" style="max-width: 38ch;">
                            Pusat informasi profil, layanan kesehatan, jadwal pelayanan, berita kegiatan, serta akses Portal Kontrol Pasien PULIH bagi masyarakat wilayah kerja UPTD Puskesmas Sukamaju.
                        </p>
                    </div>

                    <div class="col-6 col-md-4 col-lg-2">
                        <h2 class="pk-footer-heading">Menu Utama</h2>
                        <ul class="pk-footer-list">
                            @foreach ($navItems as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" class="pk-footer-link">{{ $item['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-6 col-md-4 col-lg-3">
                        <h2 class="pk-footer-heading">Layanan Digital PULIH</h2>
                        <ul class="pk-footer-list">
                            <li>
                                <a href="{{ $patientLoginUrl }}" class="pk-footer-link">Masuk Portal Pasien</a>
                            </li>
                            <li>
                                <a href="{{ $adminLoginUrl }}" class="pk-footer-link">Panel Administrasi Petugas</a>
                            </li>
                            <li>
                                <a href="{{ $servicesUrl }}#jadwal-pelayanan" class="pk-footer-link">Jadwal Pelayanan</a>
                            </li>
                            <li>
                                <a href="{{ $servicesUrl }}#persyaratan-pelayanan" class="pk-footer-link">Persyaratan Pelayanan</a>
                            </li>
                        </ul>
                    </div>

                    <div class="col-md-4 col-lg-3">
                        <h2 class="pk-footer-heading">Kontak Resmi</h2>
                        <ul class="pk-footer-list">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-geo-alt-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                                <span>[Alamat Resmi UPTD Puskesmas Sukamaju]</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-telephone-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                                <span>[Nomor Telepon Resmi Puskesmas]</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-envelope-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                                <span>[Email Resmi UPTD Puskesmas Sukamaju]</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-clock-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                                <span>[Jam Operasional Resmi Puskesmas]</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="pk-footer-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        &copy; {{ date('Y') }} UPTD Puskesmas Sukamaju. Terintegrasi dengan Sistem PULIH.
                    </div>
                    <div>
                        Informasi resmi institusi ditampilkan sesuai data terverifikasi pengelola Puskesmas.
                    </div>
                </div>
            </div>
        </footer>
    </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
