@php
    use Illuminate\Support\Facades\Route;

    $googleRedirectUrl = Route::has('admin.google.redirect')
        ? route('admin.google.redirect')
        : url('/admin/auth/google');
    $publicHomeUrl = Route::has('public.home') ? route('public.home') : url('/puskesmas');

    $isSimulatorActive = isset($simulator)
        ? (bool) $simulator
        : ((bool) config('pulih.local_oauth_simulator', false) && app()->environment('local', 'testing'));

    $allowedDomains = collect(config('pulih.admin_allowed_email_domains', []))
        ->filter(fn ($d) => is_string($d) && trim($d) !== '')
        ->values();

    $sampleAllowedDomain = $allowedDomains->first() ?: 'puskesmaspulih.go.id';
    $sampleAllowedEmail = 'ratna.wulandari@' . $sampleAllowedDomain;
    $sampleRejectedEmail = 'petugas.pribadi@gmail.com';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Masuk ke Panel Administrasi PULIH khusus petugas layanan kesehatan resmi melalui Google OAuth.">

    <title>Login Administrasi Faskes — PULIH</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pulih-auth-body">
    <a href="#admin-login-card" class="pulih-skip-link">Lewati ke panel login administrasi</a>

    <main class="pulih-auth-shell">
        <div class="pulih-auth-wrapper pulih-admin-auth-wrapper">
            {{-- Identitas Brand PULIH --}}
            <div class="pulih-auth-brand">
                <span class="pulih-brand-mark pulih-auth-brand-mark" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                        <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                    </svg>
                </span>
                <div>
                    <div class="pulih-auth-brand-title">PULIH</div>
                    <div class="pulih-auth-brand-subtitle">UPTD Puskesmas Sukamaju — Administrasi</div>
                </div>
            </div>

            {{-- Kartu Login Admin (Google OAuth Faskes) --}}
            <section id="admin-login-card" class="pulih-card-lg pulih-auth-card" aria-labelledby="adminLoginHeading">
                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="pulih-pill-badge pulih-badge-indigo">
                            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                            <span>Akses Petugas Administrasi</span>
                        </span>
                        <span class="pulih-pill-badge pulih-badge-pink">
                            <i class="bi bi-hospital-fill" aria-hidden="true"></i>
                            <span>Khusus Email Faskes</span>
                        </span>
                    </div>

                    <h1 id="adminLoginHeading" class="pulih-auth-heading mb-2">Masuk Panel Administrasi</h1>
                    <p class="pulih-text-secondary mb-0">
                        Kelola registrasi awal pasien PTM, jadwal &amp; riwayat kontrol, serta pengiriman pengingat email resmi.
                    </p>
                </div>

                @if (session('status') || session('success'))
                    <div class="pulih-alert pulih-alert--success mb-4" role="status">
                        <span class="pulih-icon-badge pulih-badge-success pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-check-circle-fill"></i>
                        </span>
                        <div class="fw-medium">{{ session('status') ?? session('success') }}</div>
                    </div>
                @endif

                @if (session('error') || $errors->any())
                    <div class="pulih-alert pulih-alert--danger mb-4" role="alert">
                        <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-shield-exclamation"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="fw-bold mb-1">Akses Ditolak</div>
                            @if (session('error'))
                                <p class="mb-0 pulih-alert-text">{{ session('error') }}</p>
                            @elseif ($errors->count() === 1)
                                <p class="mb-0 pulih-alert-text">{{ $errors->first() }}</p>
                            @else
                                <ul class="mb-0 ps-3 pulih-alert-text">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Tombol Utama Masuk dengan Google --}}
                <a href="{{ $googleRedirectUrl }}" class="pulih-google-btn w-100 mb-4">
                    <span class="pulih-google-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                        </svg>
                    </span>
                    <span>Masuk dengan Google</span>
                </a>

                {{-- Keterangan Tegas Kebijakan Email Resmi Layanan Kesehatan (BR-01) --}}
                <div class="pulih-policy-callout">
                    <div class="d-flex align-items-start gap-3">
                        <span class="pulih-icon-badge pulih-icon-badge--indigo pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
                            <i class="bi bi-building-lock"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="fw-bold pulih-text-primary mb-1">
                                Khusus Email Resmi Layanan Kesehatan
                            </div>
                            <p class="pulih-policy-text mb-2">
                                Sistem <strong>hanya mengizinkan akun Google berdomain resmi fasilitas kesehatan</strong>
                                @if ($allowedDomains->isNotEmpty())
                                    (seperti
                                    @foreach ($allowedDomains as $domain)
                                        <code class="pulih-domain-chip">{{ '@' . $domain }}</code>{{ ! $loop->last ? ', ' : '' }}
                                    @endforeach
                                    ).
                                @else
                                    yang terdaftar pada konfigurasi instansi.
                                @endif
                            </p>
                            <div class="pulih-policy-reject-note">
                                <i class="bi bi-x-octagon-fill me-1" aria-hidden="true"></i>
                                <span>Akun email umum atau pribadi (seperti <strong>@gmail.com</strong>, <strong>@yahoo.com</strong>, dan sejenisnya) otomatis ditolak.</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Panel Simulator OAuth Lokal (Hanya Tampil bila Mode Simulator Lokal Aktif) --}}
                @if ($isSimulatorActive)
                    <div class="pulih-simulator-panel mt-4" aria-labelledby="localSimulatorHeading">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="pulih-status-chip pulih-badge-warning">
                                    <i class="bi bi-terminal-fill me-1" aria-hidden="true"></i>Mode Lokal Aktif
                                </span>
                                <h2 id="localSimulatorHeading" class="h6 fw-bold mb-0 pulih-text-primary">
                                    Simulator Google OAuth (Localhost)
                                </h2>
                            </div>
                        </div>

                        <p class="small pulih-text-secondary mb-3">
                            Uji alur autentikasi Admin dan validasi domain email tanpa koneksi ke server Google. Aturan penolakan email umum tetap dijalankan penuh.
                        </p>

                        <form method="GET" action="{{ $googleRedirectUrl }}" class="mb-3">
                            <label for="simulator_email" class="form-label small fw-bold pulih-text-primary mb-1">
                                Simulasikan Email Akun Google
                            </label>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <input
                                    type="email"
                                    id="simulator_email"
                                    name="email"
                                    value="{{ old('email', $sampleAllowedEmail) }}"
                                    class="form-control pulih-form-control"
                                    placeholder="nama@puskesmaspulih.go.id"
                                    required
                                >
                                <button type="submit" class="btn-pulih-primary flex-shrink-0">
                                    <i class="bi bi-play-fill" aria-hidden="true"></i>
                                    <span>Uji Masuk</span>
                                </button>
                            </div>
                        </form>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-semibold pulih-text-secondary">Pintasan Uji:</span>
                            <a
                                href="{{ $googleRedirectUrl . '?email=' . urlencode($sampleAllowedEmail) }}"
                                class="pulih-sim-quick-chip pulih-sim-quick-chip--valid"
                            >
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span>Email Faskes ({{ $sampleAllowedEmail }})</span>
                            </a>
                            <a
                                href="{{ $googleRedirectUrl . '?email=' . urlencode($sampleRejectedEmail) }}"
                                class="pulih-sim-quick-chip pulih-sim-quick-chip--invalid"
                            >
                                <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                <span>Uji Tolak (@gmail.com)</span>
                            </a>
                        </div>
                    </div>
                @endif
            </section>

            <div class="text-center mt-4">
                <a href="{{ $publicHomeUrl }}" class="pk-text-link small">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Website UPTD Puskesmas Sukamaju</span>
                </a>
            </div>
        </div>
    </main>
</body>
</html>
