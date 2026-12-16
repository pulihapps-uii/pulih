@extends('layouts.admin')

@section('title', 'Data & Registrasi Awal Pasien')

@php
    use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $patientsIndexUrl = Route::has('admin.patients.index') ? route('admin.patients.index') : url('/admin/patients');
    $patientsStoreUrl = Route::has('admin.patients.store') ? route('admin.patients.store') : url('/admin/patients');
    $schedulesIndexUrl = Route::has('admin.schedules.index') ? route('admin.schedules.index') : url('/admin/schedules');
    $remindersIndexUrl = Route::has('admin.reminders.index') ? route('admin.reminders.index') : url('/admin/reminders');

    $searchQuery = trim((string) ($search ?? request()->query('search', '')));

    $rawPatients = $patients ?? collect();
    $isPaginated = $rawPatients instanceof PaginatorContract;

    if ($isPaginated) {
        $patientItems = $rawPatients;
        $totalPatientsCount = method_exists($rawPatients, 'total') ? $rawPatients->total() : count($rawPatients);
    } else {
        $patientCollection = collect($rawPatients);
        if (! isset($search) && $searchQuery !== '') {
            $needle = Str::lower($searchQuery);
            $patientCollection = $patientCollection->filter(static function ($p) use ($needle): bool {
                $haystack = Str::lower(implode(' ', [
                    (string) ($p->nama_lengkap ?? ''),
                    (string) ($p->nik ?? ''),
                    (string) ($p->email ?? ''),
                    (string) ($p->no_hp ?? ''),
                ]));

                return str_contains($haystack, $needle);
            })->values();
        }
        $patientItems = $patientCollection;
        $totalPatientsCount = $patientCollection->count();
    }

    $formatBirthDate = static function ($value): string {
        if (empty($value)) {
            return '-';
        }
        try {
            $c = $value instanceof \DateTimeInterface ? Carbon::instance($value)->copy() : Carbon::parse((string) $value);

            return $c->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    };
@endphp

@section('content')
    {{-- Header Halaman --}}
    <section class="mb-4" aria-labelledby="patientsPageHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="pulih-pill-badge pulih-badge-indigo mb-2">
                    <i class="bi bi-person-vcard-fill" aria-hidden="true"></i>
                    <span>Registrasi &amp; Direktori Pasien PTM</span>
                </span>
                <h1 id="patientsPageHeading" class="pulih-page-title mb-1">Data &amp; Registrasi Awal Pasien</h1>
                <p class="pulih-text-secondary mb-0">
                    Catat data pasien saat kunjungan kontrol awal. Pasien tidak perlu mendaftar mandiri.
                </p>
            </div>

            <span class="pulih-pill-badge pulih-badge-success pulih-font-readable">
                <i class="bi bi-people-fill" aria-hidden="true"></i>
                <span>{{ $totalPatientsCount }} Pasien Terdaftar</span>
            </span>
        </div>
    </section>

    <div class="row g-4 align-items-start">
        {{-- ==================================================================
             1. FORM INPUT REGISTRASI AWAL PASIEN (AUTO-CREATE AKUN ACTIVE)
             ================================================================== --}}
        <div class="col-12 col-xl-5">
            <section class="pulih-card-lg pulih-admin-panel" aria-labelledby="registerPatientFormHeading">
                <div class="pulih-admin-panel-header flex-column align-items-start gap-2">
                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 gap-2">
                        <h2 id="registerPatientFormHeading" class="h5 fw-bold mb-0">
                            Formulir Registrasi Awal Pasien
                        </h2>
                    </div>

                    {{-- Badge Informasi Wajib Sesuai BR-02 & FE-4 --}}
                    <div class="pulih-auto-account-badge">
                        <i class="bi bi-stars flex-shrink-0" aria-hidden="true"></i>
                        <span>Akun pasien otomatis dibuat &amp; aktif setelah disimpan</span>
                    </div>
                </div>

                <div class="p-3 p-sm-4">
                    @if ($errors->any())
                        <div class="pulih-alert pulih-alert--danger mb-3" role="alert">
                            <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm" aria-hidden="true">
                                <i class="bi bi-exclamation-circle-fill"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold mb-1">Mohon periksa kembali data registrasi</div>
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ $patientsStoreUrl }}" data-pulih-admin-form novalidate>
                        @csrf

                        <div class="row g-3">
                            {{-- Nama Lengkap --}}
                            <div class="col-12">
                                <label for="nama_lengkap" class="form-label pulih-field-label">
                                    Nama Lengkap Pasien <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="nama_lengkap"
                                    name="nama_lengkap"
                                    value="{{ old('nama_lengkap') }}"
                                    class="form-control pulih-form-control @error('nama_lengkap') is-invalid @enderror"
                                    placeholder="Sesuai KTP, mis. Siti Aminah"
                                    required
                                >
                                @error('nama_lengkap')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Tanggal Lahir --}}
                            <div class="col-12 col-sm-6">
                                <label for="tanggal_lahir" class="form-label pulih-field-label">
                                    Tanggal Lahir <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_lahir"
                                    name="tanggal_lahir"
                                    max="{{ now()->toDateString() }}"
                                    value="{{ old('tanggal_lahir') }}"
                                    class="form-control pulih-form-control pulih-font-readable @error('tanggal_lahir') is-invalid @enderror"
                                    required
                                >
                                @error('tanggal_lahir')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- NIK (16 Digit) --}}
                            <div class="col-12 col-sm-6">
                                <label for="nik" class="form-label pulih-field-label">
                                    NIK (16 Digit) <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="nik"
                                    name="nik"
                                    inputmode="numeric"
                                    maxlength="16"
                                    value="{{ old('nik') }}"
                                    class="form-control pulih-form-control pulih-font-readable @error('nik') is-invalid @enderror"
                                    placeholder="16 digit angka NIK"
                                    data-pulih-numeric-only
                                    required
                                >
                                @error('nik')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Email Pasien --}}
                            <div class="col-12 col-sm-6">
                                <label for="email" class="form-label pulih-field-label">
                                    Email Pasien <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    class="form-control pulih-form-control @error('email') is-invalid @enderror"
                                    placeholder="pasien@contoh.com"
                                    required
                                >
                                <div class="pulih-field-hint mt-1">Tujuan pengiriman reminder kontrol.</div>
                                @error('email')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Nomor HP --}}
                            <div class="col-12 col-sm-6">
                                <label for="no_hp" class="form-label pulih-field-label">
                                    No. HP <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="tel"
                                    id="no_hp"
                                    name="no_hp"
                                    value="{{ old('no_hp') }}"
                                    class="form-control pulih-form-control pulih-font-readable @error('no_hp') is-invalid @enderror"
                                    placeholder="0812xxxxxxxx"
                                    required
                                >
                                @error('no_hp')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Alamat Lengkap --}}
                            <div class="col-12">
                                <label for="alamat" class="form-label pulih-field-label">
                                    Alamat Lengkap <span class="text-danger">*</span>
                                </label>
                                <textarea
                                    id="alamat"
                                    name="alamat"
                                    rows="2"
                                    class="form-control pulih-form-control @error('alamat') is-invalid @enderror"
                                    placeholder="Nama jalan, nomor rumah, kelurahan/kecamatan"
                                    required
                                >{{ old('alamat') }}</textarea>
                                @error('alamat')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Catatan Administrasi --}}
                            <div class="col-12">
                                <label for="catatan_admin" class="form-label pulih-field-label">
                                    Catatan Administrasi <span class="fw-normal pulih-text-secondary">(Opsional)</span>
                                </label>
                                <textarea
                                    id="catatan_admin"
                                    name="catatan_admin"
                                    rows="2"
                                    class="form-control pulih-form-control @error('catatan_admin') is-invalid @enderror"
                                    placeholder="Misal: Pasien PTM hipertensi, biasanya hadir bersama pendamping."
                                >{{ old('catatan_admin') }}</textarea>
                                @error('catatan_admin')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 pt-1">
                                <button type="submit" class="btn-pulih-primary w-100 pulih-btn-lg" data-pulih-submit-btn>
                                    <i class="bi bi-person-check-fill" aria-hidden="true"></i>
                                    <span data-pulih-submit-label>Simpan &amp; Aktifkan Akun Pasien</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- ==================================================================
             2. TABEL PENCARIAN & DAFTAR DATA PASIEN
             ================================================================== --}}
        <div class="col-12 col-xl-7">
            <section class="pulih-card-lg pulih-admin-panel" aria-labelledby="patientDirectoryHeading">
                <div class="pulih-admin-panel-header flex-column flex-md-row align-items-stretch align-items-md-center">
                    <div>
                        <h2 id="patientDirectoryHeading" class="h5 fw-bold mb-1">Daftar Data Pasien</h2>
                        <p class="small pulih-text-secondary mb-0">Pasien login memakai Nama Lengkap &amp; Tanggal Lahir di bawah ini</p>
                    </div>

                    <form method="GET" action="{{ $patientsIndexUrl }}" role="search" class="pulih-admin-search-form">
                        <div class="pulih-search-box">
                            <span class="pulih-search-icon" aria-hidden="true">
                                <i class="bi bi-search"></i>
                            </span>
                            <input
                                type="search"
                                name="search"
                                value="{{ $searchQuery }}"
                                class="form-control pulih-search-input"
                                placeholder="Cari nama, NIK, atau email..."
                                aria-label="Cari data pasien"
                            >
                            @if ($searchQuery !== '')
                                <a href="{{ $patientsIndexUrl }}" class="pulih-search-clear" aria-label="Reset pencarian">
                                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                                </a>
                            @endif
                            <button type="submit" class="btn-pulih-primary pulih-search-submit">Cari</button>
                        </div>
                    </form>
                </div>

                @if (count($patientItems) > 0)
                    <div class="table-responsive">
                        <table class="table pulih-admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Pasien &amp; NIK</th>
                                    <th scope="col">Tgl Lahir</th>
                                    <th scope="col">Kontak &amp; Email</th>
                                    <th scope="col">Akun</th>
                                    <th scope="col" class="text-end">Pintasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($patientItems as $patientRow)
                                    @php
                                        $accountStatus = strtolower((string) ($patientRow->account?->status ?? $patientRow->status ?? 'active'));
                                        $isActiveAccount = $accountStatus === 'active';
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $patientRow->nama_lengkap ?? '-' }}</div>
                                            <div class="small pulih-text-secondary pulih-font-readable">
                                                NIK: {{ $patientRow->nik ?? '-' }}
                                            </div>
                                            @if (! empty($patientRow->catatan_admin))
                                                <div class="small pulih-text-secondary text-truncate pulih-max-note" title="{{ $patientRow->catatan_admin }}">
                                                    {{ $patientRow->catatan_admin }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="pulih-font-readable fw-semibold">
                                            {{ $formatBirthDate($patientRow->tanggal_lahir ?? null) }}
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-break">{{ $patientRow->email ?? '-' }}</div>
                                            <div class="small pulih-text-secondary pulih-font-readable">{{ $patientRow->no_hp ?? '-' }}</div>
                                        </td>
                                        <td>
                                            @if ($isActiveAccount)
                                                <span class="pulih-status-chip pulih-badge-success">
                                                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Aktif
                                                </span>
                                            @else
                                                <span class="pulih-status-chip pulih-badge-danger">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                <a
                                                    href="{{ $schedulesIndexUrl . '?id_pasien=' . urlencode((string) ($patientRow->id ?? '')) }}"
                                                    class="pulih-table-btn"
                                                    title="Tambah jadwal kontrol untuk {{ $patientRow->nama_lengkap ?? 'pasien' }}"
                                                >
                                                    <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                                                    <span>+ Jadwal</span>
                                                </a>
                                                <a
                                                    href="{{ $remindersIndexUrl . '?id_pasien=' . urlencode((string) ($patientRow->id ?? '')) }}"
                                                    class="pulih-table-btn"
                                                    title="Kirim email reminder ke {{ $patientRow->nama_lengkap ?? 'pasien' }}"
                                                >
                                                    <i class="bi bi-envelope" aria-hidden="true"></i>
                                                    <span>Email</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($isPaginated && method_exists($patientItems, 'hasPages') && $patientItems->hasPages())
                        <div class="p-3 border-top">
                            {{ $patientItems->withQueryString()->links() }}
                        </div>
                    @endif
                @else
                    <div class="p-4 p-lg-5 text-center">
                        <div class="pulih-icon-badge pulih-icon-badge--indigo mx-auto mb-3">
                            <i class="bi bi-people" aria-hidden="true"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-1">
                            @if ($searchQuery !== '')
                                Data pasien tidak ditemukan
                            @else
                                Belum ada pasien terdaftar
                            @endif
                        </h3>
                        <p class="small pulih-text-secondary mb-3">
                            @if ($searchQuery !== '')
                                Tidak ada pasien yang cocok dengan kata kunci "{{ $searchQuery }}".
                            @else
                                Gunakan formulir registrasi awal di samping untuk mendaftarkan pasien dan mengaktifkan akunnya secara otomatis.
                            @endif
                        </p>
                        @if ($searchQuery !== '')
                            <a href="{{ $patientsIndexUrl }}" class="btn-pulih-soft pulih-link-pill">Reset Pencarian</a>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
