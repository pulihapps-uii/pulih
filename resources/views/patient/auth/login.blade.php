@php
    $loginAction = route('patient.login.submit');
    $publicHomeUrl = route('public.home');

    $hasErrors = $errors->any();
    $hasNameError = $errors->has('nama_lengkap');
    $hasBirthDateError = $errors->has('tanggal_lahir');

    // Jika kedua input sudah diisi dan hanya ada 1 pesan pada nama_lengkap
    // (mis. data tidak cocok, akun belum aktif, atau batas percobaan), tampilkan satu kali di kotak info atas.
    $isSingleAuthFeedback = $hasErrors
        && $errors->count() === 1
        && $hasNameError
        && ! $hasBirthDateError
        && filled(old('nama_lengkap'))
        && filled(old('tanggal_lahir'));

    // Gagal masuk tidak boleh menunjuk satu kolom, karena tanggal lahir berfungsi seperti kata sandi.
    $isLoginFailure = $isSingleAuthFeedback || session('error');
    $markName = $hasNameError && ! $isLoginFailure;
    $markBirthDate = $hasBirthDateError && ! $isLoginFailure;

    $otherErrors = collect($errors->getMessages())
        ->except(['nama_lengkap', 'tanggal_lahir'])
        ->flatten()
        ->all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Masuk ke Portal Pasien PULIH untuk memantau jadwal dan riwayat kontrol Penyakit Tidak Menular (PTM).">

    <title>Masuk Portal Pasien — PULIH</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pulih-auth-body">
    <a href="#patient-login-card" class="pulih-skip-link">Lewati ke formulir masuk</a>

    <main class="pulih-login">
        <section class="pulih-login-hero" aria-hidden="true">
            <div class="pulih-login-hero-brand d-flex align-items-center gap-2"><x-brand-mark putih />PULIH</div>
            <div>
                <h2 class="mb-3">Jadwal kontrol Anda, mudah dilihat kapan saja.</h2>
                <p class="mb-0">Lihat tanggal kontrol berikutnya dan catatan kontrol yang sudah selesai.</p>
            </div>
            <div class="pulih-login-week">
                @foreach (range(0, 6) as $offset)
                    @php $day = now()->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->addDays($offset)->locale('id'); @endphp
                    <span class="{{ $day->isToday() ? 'is-today' : '' }}">{{ $day->isoFormat('ddd') }}<b>{{ $day->day }}</b></span>
                @endforeach
            </div>
        </section>

        <div class="pulih-login-main">
            <section id="patient-login-card" class="pulih-login-form" aria-labelledby="patientLoginHeading">
                <div class="pulih-brand">
                    <x-brand-mark />
                    <span class="pulih-brand-title">PULIH</span>
                </div>
                <div class="mb-4">
                    <h1 id="patientLoginHeading" class="pulih-page-title mb-2">Masuk ke PULIH</h1>
                    <p class="pulih-text-secondary mb-0">Cukup isi nama dan tanggal lahir Anda.</p>
                </div>

                @if (session('status') || session('success'))
                    <div class="pulih-alert pulih-alert--success mb-4" role="status">
                        <span class="pulih-icon-badge pulih-badge-success pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-check-circle-fill"></i>
                        </span>
                        <div class="fw-medium">{{ session('status') ?? session('success') }}</div>
                    </div>
                @endif

                @if (session('error') || $hasErrors)
                    <div id="patientLoginAlert" class="pulih-alert pulih-alert--danger mb-4" role="alert" @if ($isLoginFailure) tabindex="-1" autofocus @endif>
                        <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-exclamation-circle-fill"></i>
                        </span>
                        <div class="min-w-0">
                            @if (session('error'))
                                <div class="fw-bold mb-1">Belum berhasil masuk</div>
                                <p class="mb-0 pulih-alert-text">{{ session('error') }}</p>
                            @elseif ($isSingleAuthFeedback)
                                <div class="fw-bold mb-1">Belum berhasil masuk</div>
                                <p class="mb-0 pulih-alert-text">{{ $errors->first('nama_lengkap') }}</p>
                            @else
                                <div class="fw-bold mb-1">Mohon periksa kembali data Anda</div>
                                <p class="mb-0 pulih-alert-text">
                                    Pastikan Nama Lengkap dan Tanggal Lahir sudah terisi dengan benar pada kolom di bawah ini.
                                </p>
                                @if (! empty($otherErrors))
                                    <ul class="mb-0 mt-2 ps-3 pulih-alert-text">
                                        @foreach ($otherErrors as $otherError)
                                            <li>{{ $otherError }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif

                <div class="pulih-alert pulih-alert--success mb-4">
                    <div>
                        <div class="fw-bold mb-1">Akun demo</div>
                        <p class="mb-0 pulih-alert-text">
                            Nama Lengkap: <strong>Siti Aminah</strong><br>
                            Tanggal Lahir: <strong>12 Maret 1958</strong>
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ $loginAction }}" data-pulih-login-form novalidate>
                    @csrf

                    {{-- Input 1: Nama Lengkap --}}
                    <div class="mb-3 pb-1">
                        <label for="nama_lengkap" class="form-label pulih-field-label">
                            Nama Lengkap
                        </label>
                        <div class="pulih-input-group">
                            <span class="pulih-input-icon" aria-hidden="true">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <input
                                id="nama_lengkap"
                                name="nama_lengkap"
                                type="text"
                                class="form-control pulih-form-control pulih-form-control--with-icon {{ $markName ? 'is-invalid' : '' }}"
                                value="{{ old('nama_lengkap') }}"
                                placeholder="Contoh: Siti Aminah"
                                autocomplete="name"
                                aria-invalid="{{ $markName ? 'true' : 'false' }}"
                                aria-describedby="namaLengkapHint{{ $markName ? ' namaLengkapError' : ($isLoginFailure ? ' patientLoginAlert' : '') }}"
                                required
                                @if (! session('error') && ! $hasErrors) autofocus @endif
                            >
                        </div>
                        @if ($markName)
                            <div id="namaLengkapError" class="pulih-field-error mt-2" role="alert">
                                <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>{{ $errors->first('nama_lengkap') }}
                            </div>
                        @endif
                        <div id="namaLengkapHint" class="pulih-field-hint mt-1">
                            Tulis sesuai nama saat didaftarkan petugas.
                        </div>
                    </div>

                    {{-- Input 2: Tanggal Lahir --}}
                    <div class="mb-4">
                        <label for="tanggal_lahir" class="form-label pulih-field-label">
                            Tanggal Lahir
                        </label>
                        <div class="pulih-input-group">
                            <span class="pulih-input-icon" aria-hidden="true">
                                <i class="bi bi-calendar-event-fill"></i>
                            </span>
                            <input
                                id="tanggal_lahir"
                                name="tanggal_lahir"
                                type="date"
                                max="{{ now()->toDateString() }}"
                                class="form-control pulih-form-control pulih-form-control--with-icon pulih-font-readable {{ $markBirthDate ? 'is-invalid' : '' }}"
                                value="{{ old('tanggal_lahir') }}"
                                autocomplete="bday"
                                aria-invalid="{{ $markBirthDate ? 'true' : 'false' }}"
                                aria-describedby="tanggalLahirHint{{ $markBirthDate ? ' tanggalLahirError' : ($isLoginFailure ? ' patientLoginAlert' : '') }}"
                                required
                            >
                        </div>
                        @if ($markBirthDate)
                            <div id="tanggalLahirError" class="pulih-field-error mt-2" role="alert">
                                <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>{{ $errors->first('tanggal_lahir') }}
                            </div>
                        @endif
                        <div id="tanggalLahirHint" class="pulih-field-hint mt-1">
                            Pilih tanggal, bulan, dan tahun lahir Anda.
                        </div>
                    </div>

                    {{-- Tombol Utama Primary Brand (#0D47A1) --}}
                    <button type="submit" class="btn-pulih-primary w-100 pulih-btn-lg" data-pulih-submit-btn>
                        <span data-pulih-submit-label>Masuk</span>
                        
                    </button>
                </form>

                <p class="small pulih-text-secondary mt-3 mb-4">
                    Belum bisa masuk? Hubungi petugas administrasi di tempat Anda kontrol.
                </p>
                <a href="{{ $publicHomeUrl }}" class="pk-text-link small">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Website Puskesmas PULIH</span>
                </a>
            </section>
        </div>
    </main>
</body>
</html>
