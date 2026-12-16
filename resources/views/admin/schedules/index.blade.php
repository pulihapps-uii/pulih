@extends('layouts.admin')

@section('title', 'Kelola Jadwal & Riwayat Kontrol')

@php
    use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $schedulesIndexUrl = Route::has('admin.schedules.index') ? route('admin.schedules.index') : url('/admin/schedules');
    $schedulesStoreUrl = Route::has('admin.schedules.store') ? route('admin.schedules.store') : url('/admin/schedules');
    $patientsIndexUrl = Route::has('admin.patients.index') ? route('admin.patients.index') : url('/admin/patients');
    $remindersIndexUrl = Route::has('admin.reminders.index') ? route('admin.reminders.index') : url('/admin/reminders');
    $hasCompleteRoute = Route::has('admin.schedules.complete');

    $patientsList = collect($patients ?? []);
    $preselectedPatientId = (string) old('id_pasien', request()->query('id_pasien', request()->query('patient_id', '')));

    $rawStatusFilter = strtolower(trim((string) ($status ?? $filter ?? request()->query('status', request()->query('filter', 'all')))));
    $activeStatusFilter = in_array($rawStatusFilter, ['scheduled', 'completed', 'cancelled'], true)
        ? $rawStatusFilter
        : 'all';

    $searchQuery = trim((string) ($search ?? request()->query('search', '')));

    $rawSchedules = $schedules ?? collect();
    $isPaginated = $rawSchedules instanceof PaginatorContract;

    if ($isPaginated) {
        $scheduleItems = $rawSchedules;
        $totalSchedulesCount = method_exists($rawSchedules, 'total') ? $rawSchedules->total() : count($rawSchedules);
    } else {
        $scheduleCollection = collect($rawSchedules);

        if (! isset($status) && ! isset($filter) && $activeStatusFilter !== 'all') {
            $scheduleCollection = $scheduleCollection
                ->filter(fn ($row) => strtolower((string) ($row->status ?? 'scheduled')) === $activeStatusFilter)
                ->values();
        }

        if (! isset($search) && $searchQuery !== '') {
            $needle = Str::lower($searchQuery);
            $scheduleCollection = $scheduleCollection->filter(static function ($row) use ($needle): bool {
                $haystack = Str::lower(implode(' ', [
                    (string) ($row->patient?->nama_lengkap ?? ''),
                    (string) ($row->poli_layanan ?? ''),
                    (string) ($row->catatan ?? ''),
                ]));

                return str_contains($haystack, $needle);
            })->values();
        }

        $scheduleItems = $scheduleCollection;
        $totalSchedulesCount = $scheduleCollection->count();
    }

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

    $formatDate = static function ($value) use ($toCarbon): string {
        $c = $toCarbon($value);

        return $c ? $c->locale('id')->translatedFormat('l, d M Y') : (empty($value) ? '-' : (string) $value);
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

    $buildFilterUrl = static function (string $statusTarget) use ($schedulesIndexUrl, $searchQuery): string {
        $params = [];
        if ($statusTarget !== 'all') {
            $params['status'] = $statusTarget;
        }
        if ($searchQuery !== '') {
            $params['search'] = $searchQuery;
        }

        return empty($params) ? $schedulesIndexUrl : ($schedulesIndexUrl . '?' . http_build_query($params));
    };

    $quickPoliChoices = [
        'Poli Penyakit Dalam',
        'Kontrol PTM',
        'Cek Tensi',
        'Poli Jantung',
        'Poli Umum',
    ];
@endphp

@section('content')
    {{-- Header Halaman --}}
    <section class="mb-4" aria-labelledby="schedulesAdminHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="pulih-pill-badge pulih-badge-indigo mb-2">
                    <i class="bi bi-calendar2-check-fill" aria-hidden="true"></i>
                    <span>Manajemen Kunjungan Kontrol</span>
                </span>
                <h1 id="schedulesAdminHeading" class="pulih-page-title mb-1">Kelola Jadwal &amp; Riwayat Kontrol</h1>
                <p class="pulih-text-secondary mb-0">
                    Tambahkan jadwal kontrol mendatang dan tandai kunjungan selesai agar masuk ke Riwayat Kontrol pasien.
                </p>
            </div>

            <a href="{{ $remindersIndexUrl }}" class="btn-pulih-soft">
                <i class="bi bi-envelope-paper-heart-fill" aria-hidden="true"></i>
                <span>Kirim Reminder Email</span>
            </a>
        </div>
    </section>

    <div class="row g-4 align-items-start">
        {{-- ==================================================================
             1. FORM TAMBAH JADWAL KONTROL BARU
             ================================================================== --}}
        <div class="col-12 col-xl-4">
            <section class="pulih-card-lg pulih-admin-panel" aria-labelledby="createScheduleFormHeading">
                <div class="pulih-admin-panel-header">
                    <div>
                        <h2 id="createScheduleFormHeading" class="h5 fw-bold mb-1">Tambah Jadwal Kontrol</h2>
                        <p class="small pulih-text-secondary mb-0">Jadwal baru otomatis tampil di portal pasien</p>
                    </div>
                </div>

                <div class="p-3 p-sm-4">
                    @if ($errors->any())
                        <div class="pulih-alert pulih-alert--danger mb-3" role="alert">
                            <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm" aria-hidden="true">
                                <i class="bi bi-exclamation-circle-fill"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold mb-1">Jadwal belum dapat disimpan</div>
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ $schedulesStoreUrl }}" data-pulih-admin-form novalidate>
                        @csrf

                        <div class="row g-3">
                            {{-- Pilih Pasien --}}
                            <div class="col-12">
                                <label for="id_pasien" class="form-label pulih-field-label">
                                    Pilih Pasien <span class="text-danger">*</span>
                                </label>
                                <select
                                    id="id_pasien"
                                    name="id_pasien"
                                    class="form-select pulih-form-control @error('id_pasien') is-invalid @enderror"
                                    required
                                >
                                    <option value="">-- Pilih pasien terdaftar --</option>
                                    @foreach ($patientsList as $p)
                                        <option
                                            value="{{ $p->id }}"
                                            @selected($preselectedPatientId !== '' && (string) $p->id === $preselectedPatientId)
                                        >
                                            {{ $p->nama_lengkap }}{{ ! empty($p->nik) ? ' — ' . $p->nik : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($patientsList->isEmpty())
                                    <div class="pulih-field-hint mt-1">
                                        Belum ada daftar pasien. <a href="{{ $patientsIndexUrl }}" class="fw-semibold">Daftarkan pasien lebih dulu</a>.
                                    </div>
                                @endif
                                @error('id_pasien')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Tanggal Kontrol --}}
                            <div class="col-12 col-sm-7">
                                <label for="tanggal_kontrol" class="form-label pulih-field-label">
                                    Tanggal Kontrol <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_kontrol"
                                    name="tanggal_kontrol"
                                    value="{{ old('tanggal_kontrol', now()->addDay()->toDateString()) }}"
                                    class="form-control pulih-form-control pulih-font-readable @error('tanggal_kontrol') is-invalid @enderror"
                                    required
                                >
                                @error('tanggal_kontrol')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Jam Kontrol --}}
                            <div class="col-12 col-sm-5">
                                <label for="waktu_kontrol" class="form-label pulih-field-label">
                                    Jam (WIB) <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="time"
                                    id="waktu_kontrol"
                                    name="waktu_kontrol"
                                    value="{{ old('waktu_kontrol', '08:30') }}"
                                    class="form-control pulih-form-control pulih-font-readable @error('waktu_kontrol') is-invalid @enderror"
                                    required
                                >
                                @error('waktu_kontrol')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Poli / Layanan --}}
                            <div class="col-12">
                                <label for="poli_layanan" class="form-label pulih-field-label">
                                    Poli / Layanan <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="poli_layanan"
                                    name="poli_layanan"
                                    value="{{ old('poli_layanan') }}"
                                    class="form-control pulih-form-control @error('poli_layanan') is-invalid @enderror"
                                    placeholder="Misal: Poli Penyakit Dalam"
                                    required
                                >
                                <div class="d-flex flex-wrap gap-1 mt-2" aria-label="Pilihan cepat poli layanan">
                                    @foreach ($quickPoliChoices as $poliChoice)
                                        <button
                                            type="button"
                                            class="pulih-quick-fill-chip"
                                            data-pulih-fill-target="#poli_layanan"
                                            data-pulih-fill-value="{{ $poliChoice }}"
                                        >
                                            {{ $poliChoice }}
                                        </button>
                                    @endforeach
                                </div>
                                @error('poli_layanan')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Catatan Kontrol --}}
                            <div class="col-12">
                                <label for="catatan" class="form-label pulih-field-label">
                                    Catatan Persiapan / Kontrol <span class="fw-normal pulih-text-secondary">(Opsional)</span>
                                </label>
                                <textarea
                                    id="catatan"
                                    name="catatan"
                                    rows="3"
                                    class="form-control pulih-form-control @error('catatan') is-invalid @enderror"
                                    placeholder="Misal: Harap datang 15 menit lebih awal dan membawa buku kontrol."
                                >{{ old('catatan') }}</textarea>
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    <button
                                        type="button"
                                        class="pulih-quick-fill-chip"
                                        data-pulih-fill-target="#catatan"
                                        data-pulih-fill-value="Harap datang 15 menit lebih awal dan membawa buku kontrol."
                                    >
                                        + Bawa buku kontrol
                                    </button>
                                    <button
                                        type="button"
                                        class="pulih-quick-fill-chip"
                                        data-pulih-fill-target="#catatan"
                                        data-pulih-fill-value="Mohon membawa sisa obat rutin dan kartu identitas."
                                    >
                                        + Bawa sisa obat
                                    </button>
                                </div>
                                @error('catatan')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 pt-1">
                                <button type="submit" class="btn-pulih-primary w-100 pulih-btn-lg" data-pulih-submit-btn>
                                    <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i>
                                    <span data-pulih-submit-label>Simpan Jadwal Kontrol</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- ==================================================================
             2. DAFTAR JADWAL & RIWAYAT KONTROL + TOMBOL TANDAI SELESAI
             ================================================================== --}}
        <div class="col-12 col-xl-8">
            <section class="pulih-card-lg pulih-admin-panel" aria-labelledby="scheduleListAdminHeading">
                <div class="pulih-admin-panel-header flex-column align-items-stretch gap-3">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div>
                            <h2 id="scheduleListAdminHeading" class="h5 fw-bold mb-1">Daftar Jadwal &amp; Riwayat Kontrol</h2>
                            <p class="small pulih-text-secondary mb-0">
                                Menampilkan {{ $totalSchedulesCount }} jadwal kontrol pasien
                            </p>
                        </div>

                        <form method="GET" action="{{ $schedulesIndexUrl }}" role="search" class="pulih-admin-search-form">
                            @if ($activeStatusFilter !== 'all')
                                <input type="hidden" name="status" value="{{ $activeStatusFilter }}">
                            @endif
                            <div class="pulih-search-box">
                                <span class="pulih-search-icon" aria-hidden="true">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input
                                    type="search"
                                    name="search"
                                    value="{{ $searchQuery }}"
                                    class="form-control pulih-search-input"
                                    placeholder="Cari pasien atau poli..."
                                    aria-label="Cari jadwal kontrol"
                                >
                                @if ($searchQuery !== '')
                                    <a href="{{ $buildFilterUrl($activeStatusFilter) === $schedulesIndexUrl ? $schedulesIndexUrl : ($activeStatusFilter !== 'all' ? $schedulesIndexUrl . '?status=' . $activeStatusFilter : $schedulesIndexUrl) }}" class="pulih-search-clear" aria-label="Reset pencarian">
                                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                                    </a>
                                @endif
                                <button type="submit" class="btn-pulih-primary pulih-search-submit">Cari</button>
                            </div>
                        </form>
                    </div>

                    {{-- Filter Status Jadwal --}}
                    <div class="pulih-filter-pills" role="navigation" aria-label="Filter status jadwal kontrol">
                        <a href="{{ $buildFilterUrl('all') }}" class="pulih-filter-pill {{ $activeStatusFilter === 'all' ? 'is-active' : '' }}">
                            <span class="pulih-filter-dot" aria-hidden="true"></span>
                            <span>Semua Status</span>
                        </a>
                        <a href="{{ $buildFilterUrl('scheduled') }}" class="pulih-filter-pill {{ $activeStatusFilter === 'scheduled' ? 'is-active' : '' }}">
                            <span class="pulih-filter-dot" aria-hidden="true"></span>
                            <span>Terjadwal</span>
                        </a>
                        <a href="{{ $buildFilterUrl('completed') }}" class="pulih-filter-pill {{ $activeStatusFilter === 'completed' ? 'is-active' : '' }}">
                            <span class="pulih-filter-dot" aria-hidden="true"></span>
                            <span>Selesai (Riwayat)</span>
                        </a>
                    </div>
                </div>

                @if (count($scheduleItems) > 0)
                    <div class="table-responsive">
                        <table class="table pulih-admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Pasien</th>
                                    <th scope="col">Layanan &amp; Catatan</th>
                                    <th scope="col">Waktu Kontrol</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($scheduleItems as $scheduleRow)
                                    @php
                                        $rowStatus = strtolower((string) ($scheduleRow->status ?? 'scheduled'));
                                        $isRowCompleted = $rowStatus === 'completed';
                                        $isRowCancelled = $rowStatus === 'cancelled';
                                        $pName = $scheduleRow->patient?->nama_lengkap ?? 'Pasien #' . ($scheduleRow->id_pasien ?? '-');
                                        $pEmail = $scheduleRow->patient?->email ?? null;
                                        $completeAction = ($hasCompleteRoute && ! empty($scheduleRow->id))
                                            ? route('admin.schedules.complete', $scheduleRow->id)
                                            : url('/admin/schedules/' . ($scheduleRow->id ?? 0) . '/complete');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $pName }}</div>
                                            @if ($pEmail)
                                                <div class="small pulih-text-secondary text-break">{{ $pEmail }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $scheduleRow->poli_layanan ?? 'Kontrol PTM' }}</div>
                                            @if (! empty($scheduleRow->catatan))
                                                <div class="small pulih-text-secondary text-truncate pulih-max-note" title="{{ $scheduleRow->catatan }}">
                                                    {{ $scheduleRow->catatan }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="pulih-font-readable">
                                            <div class="fw-bold">{{ $formatDate($scheduleRow->tanggal_kontrol ?? null) }}</div>
                                            <div class="small pulih-text-secondary">{{ $formatTime($scheduleRow->waktu_kontrol ?? null) }}</div>
                                        </td>
                                        <td>
                                            @if ($isRowCompleted)
                                                <span class="pulih-status-chip pulih-badge-success">
                                                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Selesai
                                                </span>
                                            @elseif ($isRowCancelled)
                                                <span class="pulih-status-chip pulih-badge-danger">Dibatalkan</span>
                                            @else
                                                <span class="pulih-status-chip pulih-badge-indigo">
                                                    <i class="bi bi-clock-fill me-1" aria-hidden="true"></i>Terjadwal
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if (! $isRowCompleted && ! $isRowCancelled)
                                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                    {{-- Tombol Tandai Selesai (PATCH admin.schedules.complete) --}}
                                                    <form method="POST" action="{{ $completeAction }}" class="d-inline" data-pulih-admin-form>
                                                        @csrf
                                                        @method('PATCH')
                                                        <button
                                                            type="submit"
                                                            class="pulih-table-btn pulih-table-btn--success"
                                                            data-pulih-submit-btn
                                                            title="Tandai kunjungan selesai agar masuk ke riwayat pasien"
                                                        >
                                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                            <span data-pulih-submit-label>Tandai Selesai</span>
                                                        </button>
                                                    </form>

                                                    <a
                                                        href="{{ $remindersIndexUrl . '?id_pasien=' . urlencode((string) ($scheduleRow->id_pasien ?? '')) . '&id_jadwal=' . urlencode((string) ($scheduleRow->id ?? '')) }}"
                                                        class="pulih-table-btn"
                                                        title="Kirim pengingat email untuk jadwal ini"
                                                    >
                                                        <i class="bi bi-envelope" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                            @else
                                                <span class="small fw-semibold pulih-text-secondary">
                                                    <i class="bi bi-archive me-1" aria-hidden="true"></i>Tercatat di Riwayat
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($isPaginated && method_exists($scheduleItems, 'hasPages') && $scheduleItems->hasPages())
                        <div class="p-3 border-top">
                            {{ $scheduleItems->withQueryString()->links() }}
                        </div>
                    @endif
                @else
                    <div class="p-4 p-lg-5 text-center">
                        <div class="pulih-icon-badge pulih-icon-badge--indigo mx-auto mb-3">
                            <i class="bi bi-calendar2-x" aria-hidden="true"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-1">Belum ada data jadwal kontrol</h3>
                        <p class="small pulih-text-secondary mb-3">
                            @if ($searchQuery !== '' || $activeStatusFilter !== 'all')
                                Tidak ada jadwal yang sesuai dengan filter atau pencarian saat ini.
                            @else
                                Tambahkan jadwal kontrol baru menggunakan formulir di sebelah kiri.
                            @endif
                        </p>
                        @if ($searchQuery !== '' || $activeStatusFilter !== 'all')
                            <a href="{{ $schedulesIndexUrl }}" class="btn-pulih-soft pulih-link-pill">Tampilkan Semua Jadwal</a>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
