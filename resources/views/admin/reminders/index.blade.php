@extends('layouts.admin')

@section('title', 'Kirim Reminder Email Pasien')

@php
    use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $remindersIndexUrl = Route::has('admin.reminders.index') ? route('admin.reminders.index') : url('/admin/reminders');
    $remindersSendUrl = Route::has('admin.reminders.send') ? route('admin.reminders.send') : url('/admin/reminders');
    $hasResendRoute = Route::has('admin.reminders.resend');

    $patientsList = collect($patients ?? []);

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

    $formatDateLong = static function ($value) use ($toCarbon): string {
        $c = $toCarbon($value);

        return $c ? $c->locale('id')->translatedFormat('l, j F Y') : (empty($value) ? '' : (string) $value);
    };

    $formatDateShort = static function ($value, string $pattern = 'd M Y, H:i') use ($toCarbon): string {
        $c = $toCarbon($value);

        return $c ? ($c->locale('id')->translatedFormat($pattern) . ' WIB') : '-';
    };

    $formatTimeClean = static function ($value): string {
        if (empty($value)) {
            return '08:30';
        }
        $raw = trim((string) $value);
        try {
            return Carbon::parse($raw)->format('H:i');
        } catch (\Throwable) {
            return str_replace(' WIB', '', $raw);
        }
    };

    // Kumpulkan daftar jadwal terkait dari $schedules / $upcomingSchedules atau relasi controlSchedules pasien
    $schedulesList = collect($schedules ?? $upcomingSchedules ?? []);
    if ($schedulesList->isEmpty() && $patientsList->isNotEmpty()) {
        $schedulesList = $patientsList->flatMap(function ($p) {
            if (is_object($p) && method_exists($p, 'relationLoaded') && $p->relationLoaded('controlSchedules')) {
                return $p->controlSchedules;
            }

            return [];
        })->values();
    }

    $preselectedPatientId = (string) old('id_pasien', request()->query('id_pasien', request()->query('patient_id', '')));
    $preselectedScheduleId = (string) old('id_jadwal', request()->query('id_jadwal', request()->query('schedule_id', '')));

    if ($preselectedPatientId === '' && $preselectedScheduleId !== '') {
        $matchedSchedule = $schedulesList->first(fn ($s) => (string) ($s->id ?? '') === $preselectedScheduleId);
        if ($matchedSchedule && ! empty($matchedSchedule->id_pasien)) {
            $preselectedPatientId = (string) $matchedSchedule->id_pasien;
        }
    }

    $rawStatusFilter = strtolower(trim((string) ($status ?? $filter ?? request()->query('status', 'all'))));
    $activeStatusFilter = in_array($rawStatusFilter, ['sent', 'failed', 'queued'], true)
        ? $rawStatusFilter
        : 'all';

    $rawReminders = $reminders ?? $emailReminders ?? collect();
    $isPaginated = $rawReminders instanceof PaginatorContract;

    if ($isPaginated) {
        $reminderItems = $rawReminders;
        $totalRemindersCount = method_exists($rawReminders, 'total') ? $rawReminders->total() : count($rawReminders);
    } else {
        $reminderCollection = collect($rawReminders);
        if (! isset($status) && ! isset($filter) && $activeStatusFilter !== 'all') {
            $reminderCollection = $reminderCollection
                ->filter(fn ($r) => strtolower((string) ($r->status_kirim ?? 'queued')) === $activeStatusFilter)
                ->values();
        }
        $reminderItems = $reminderCollection;
        $totalRemindersCount = $reminderCollection->count();
    }
@endphp

@section('content')
    @php $showHistory = request()->hasAny(['status', 'page', 'search']) && ! $errors->any(); @endphp

    <section class="mb-4" aria-labelledby="remindersAdminHeading">
        <h1 id="remindersAdminHeading" class="pulih-page-title mb-1">Reminder Email</h1>
        <p class="pulih-text-secondary mb-3">Pengingat dikirim langsung ke email pasien.</p>
        <div class="nav pulih-tabs" role="tablist">
            <button type="button" class="nav-link {{ $showHistory ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#tabWrite" role="tab">Tulis Reminder</button>
            <button type="button" class="nav-link {{ $showHistory ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabHistory" role="tab">Riwayat Pengiriman ({{ $totalRemindersCount }})</button>
        </div>
    </section>

    <div class="tab-content">
    <div class="tab-pane {{ $showHistory ? '' : 'show active' }}" id="tabWrite" role="tabpanel">
    <div class="row g-4 align-items-start">
        {{-- ==================================================================
             1. FORM TULIS & KIRIM REMINDER EMAIL + TEMPLATE PESAN CEPAT
             ================================================================== --}}
        <div class="col-12 col-xl-8">
            <section class="pulih-card-lg pulih-admin-panel" aria-labelledby="sendReminderFormHeading">
                <div class="pulih-admin-panel-header">
                    <div>
                        <h2 id="sendReminderFormHeading" class="h5 fw-bold mb-1">Formulir Pengingat Email</h2>
                        <p class="small pulih-text-secondary mb-0">Pilih pasien &amp; gunakan template cepat ramah lansia</p>
                    </div>
                </div>

                <div class="p-3 p-sm-4">
                    @if ($errors->any())
                        <div class="pulih-alert pulih-alert--danger mb-3" role="alert">
                            <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm" aria-hidden="true">
                                <i class="bi bi-exclamation-circle-fill"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold mb-1">Pengingat belum dapat dikirim</div>
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ $remindersSendUrl }}" data-pulih-reminder-form data-pulih-admin-form novalidate>
                        @csrf

                        <div class="row g-3">
                            {{-- Pilih Pasien --}}
                            <div class="col-12">
                                <label for="reminder_id_pasien" class="form-label pulih-field-label">
                                    Pasien Penerima <span class="text-danger">*</span>
                                </label>
                                <select
                                    id="reminder_id_pasien"
                                    name="id_pasien"
                                    class="form-select pulih-form-control @error('id_pasien') is-invalid @enderror"
                                    data-pulih-reminder-patient
                                    required
                                >
                                    <option value="" data-patient-name="" data-patient-email="">-- Pilih pasien penerima --</option>
                                    @foreach ($patientsList as $p)
                                        <option
                                            value="{{ $p->id }}"
                                            data-patient-name="{{ $p->nama_lengkap }}"
                                            data-patient-email="{{ $p->email }}"
                                            @selected($preselectedPatientId !== '' && (string) $p->id === $preselectedPatientId)
                                        >
                                            {{ $p->nama_lengkap }} ({{ $p->email }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pulih-email-target-preview mt-2" data-pulih-target-email-wrap>
                                    <i class="bi bi-envelope-at-fill text-primary" aria-hidden="true"></i>
                                    <span>Email tujuan: <strong data-pulih-target-email-text>Pilih pasien terlebih dahulu</strong></span>
                                </div>
                                @error('id_pasien')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Pilih Jadwal Kontrol Terkait (Opsional) --}}
                            <div class="col-12">
                                <label for="reminder_id_jadwal" class="form-label pulih-field-label">
                                    Kaitkan Jadwal Kontrol <span class="fw-normal pulih-text-secondary">(Opsional)</span>
                                </label>
                                <select
                                    id="reminder_id_jadwal"
                                    name="id_jadwal"
                                    class="form-select pulih-form-control @error('id_jadwal') is-invalid @enderror"
                                    data-pulih-reminder-schedule
                                >
                                    <option value="">-- Tanpa kaitan jadwal spesifik / Umum --</option>
                                    @foreach ($schedulesList as $sch)
                                        @php
                                            $schDateLong = $formatDateLong($sch->tanggal_kontrol ?? null);
                                            $schTimeClean = $formatTimeClean($sch->waktu_kontrol ?? null);
                                            $schPoli = $sch->poli_layanan ?? 'Kontrol Kesehatan';
                                            $schPatientName = $sch->patient?->nama_lengkap ?? null;
                                        @endphp
                                        <option
                                            value="{{ $sch->id }}"
                                            data-patient-id="{{ $sch->id_pasien }}"
                                            data-date-label="{{ $schDateLong }}"
                                            data-time-label="{{ $schTimeClean }}"
                                            data-poli-label="{{ $schPoli }}"
                                            @selected($preselectedScheduleId !== '' && (string) $sch->id === $preselectedScheduleId)
                                        >
                                            {{ $schDateLong }} ({{ $schTimeClean }} WIB) — {{ $schPoli }}{{ $schPatientName ? ' [' . $schPatientName . ']' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_jadwal')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Template Pesan Cepat (FR-05 & BR-06) --}}
                            <div class="col-12">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="pulih-field-label mb-0">Template Pesan Cepat</span>
                                    <span class="small pulih-text-secondary">Klik untuk isi otomatis</span>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="pulih-template-btn"
                                        data-pulih-reminder-template="rutin"
                                    >
                                        <i class="bi bi-calendar2-heart" aria-hidden="true"></i>
                                        <span>Pengingat H-2 Rutin</span>
                                    </button>
                                    <button
                                        type="button"
                                        class="pulih-template-btn"
                                        data-pulih-reminder-template="besok"
                                    >
                                        <i class="bi bi-alarm" aria-hidden="true"></i>
                                        <span>Pengingat Besok</span>
                                    </button>
                                    <button
                                        type="button"
                                        class="pulih-template-btn"
                                        data-pulih-reminder-template="jadwal_baru"
                                    >
                                        <i class="bi bi-bell" aria-hidden="true"></i>
                                        <span>Info Jadwal Baru</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Subjek Email --}}
                            <div class="col-12">
                                <label for="reminder_subjek" class="form-label pulih-field-label">
                                    Subjek Email <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="reminder_subjek"
                                    name="subjek"
                                    value="{{ old('subjek') }}"
                                    class="form-control pulih-form-control @error('subjek') is-invalid @enderror"
                                    placeholder="Misal: Pengingat Jadwal Kontrol - Jumat, 18 Desember 2026"
                                    data-pulih-reminder-subject
                                    required
                                >
                                @error('subjek')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Isi Pesan Reminder --}}
                            <div class="col-12">
                                <label for="reminder_isi_pesan" class="form-label pulih-field-label">
                                    Isi Pesan Pengingat <span class="text-danger">*</span>
                                </label>
                                <textarea
                                    id="reminder_isi_pesan"
                                    name="isi_pesan"
                                    rows="6"
                                    class="form-control pulih-form-control @error('isi_pesan') is-invalid @enderror"
                                    placeholder="Tuliskan pesan pengingat yang jelas, sopan, dan mudah dipahami..."
                                    data-pulih-reminder-body
                                    required
                                >{{ old('isi_pesan') }}</textarea>
                                @error('isi_pesan')
                                    <div class="pulih-field-error mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Peringatan Privasi Medis BR-06 --}}
                            <div class="col-12">
                                <div class="pulih-privacy-hint">
                                    <i class="bi bi-shield-check flex-shrink-0 mt-1" aria-hidden="true"></i>
                                    <span>
                                        <strong>Panduan Privasi (BR-06):</strong> Gunakan bahasa singkat dan sopan tanpa mencantumkan diagnosis medis detail atau hasil laboratorium sensitif di dalam email.
                                    </span>
                                </div>
                            </div>

                            <div class="col-12 pt-1">
                                <button type="submit" class="btn-pulih-primary w-100 pulih-btn-lg" data-pulih-submit-btn>
                                    <i class="bi bi-send-check-fill" aria-hidden="true"></i>
                                    <span data-pulih-submit-label>Kirim Reminder ke Email Pasien</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <h2 class="h6 fw-bold mb-2">Yang diterima pasien</h2>
            <div class="pulih-card overflow-hidden">
                <div class="pulih-mail-head"><b>PULIH</b><span>UPTD Puskesmas Sukamaju</span></div>
                <div class="p-3">
                    <div class="fw-bold mb-2" data-pulih-preview-subject>Subjek pesan</div>
                    <div class="small" style="white-space: pre-line" data-pulih-preview-body>Isi pesan akan tampil di sini.</div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="tab-pane {{ $showHistory ? 'show active' : '' }}" id="tabHistory" role="tabpanel">
    <div class="row">
        <div class="col-12">
            <section class="pulih-card-lg pulih-admin-panel" aria-labelledby="reminderLogsHeading">
                <div class="pulih-admin-panel-header flex-column align-items-stretch gap-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="reminderLogsHeading" class="h5 fw-bold mb-1">Riwayat &amp; Status Pengiriman Email</h2>
                            <p class="small pulih-text-secondary mb-0">
                                Gunakan tombol <strong>Kirim Ulang</strong> apabila terdapat pengiriman berstatus Gagal
                            </p>
                        </div>
                    </div>

                    {{-- Filter Status Pengiriman --}}
                    <div class="pulih-filter-pills" role="navigation" aria-label="Filter status pengiriman email">
                        <a href="{{ $remindersIndexUrl }}" class="pulih-filter-pill {{ $activeStatusFilter === 'all' ? 'is-active' : '' }}">
                            <span class="pulih-filter-dot" aria-hidden="true"></span>
                            <span>Semua</span>
                        </a>
                        <a href="{{ $remindersIndexUrl . '?status=sent' }}" class="pulih-filter-pill {{ $activeStatusFilter === 'sent' ? 'is-active' : '' }}">
                            <span class="pulih-filter-dot" aria-hidden="true"></span>
                            <span>Terkirim</span>
                        </a>
                        <a href="{{ $remindersIndexUrl . '?status=failed' }}" class="pulih-filter-pill {{ $activeStatusFilter === 'failed' ? 'is-active' : '' }}">
                            <span class="pulih-filter-dot" aria-hidden="true"></span>
                            <span>Gagal</span>
                        </a>
                    </div>
                </div>

                @if (count($reminderItems) > 0)
                    <div class="table-responsive">
                        <table class="table pulih-admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Pasien &amp; Email Tujuan</th>
                                    <th scope="col">Subjek &amp; Pesan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Waktu</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reminderItems as $remRow)
                                    @php
                                        $sendStatus = strtolower((string) ($remRow->status_kirim ?? 'queued'));
                                        $isSent = $sendStatus === 'sent';
                                        $isFailed = $sendStatus === 'failed';
                                        // Sama dengan aturan di ReminderService::resend().
                                        $isStuck = $sendStatus === 'queued'
                                            && $remRow->created_at?->lt(now()->subMinutes(\App\Services\ReminderService::STUCK_AFTER_MINUTES));
                                        $pName = $remRow->patient?->nama_lengkap ?? 'Pasien #' . ($remRow->id_pasien ?? '-');
                                        $targetMail = $remRow->email_tujuan ?? $remRow->patient?->email ?? '-';
                                        $resendAction = ($hasResendRoute && ! empty($remRow->id))
                                            ? route('admin.reminders.resend', $remRow->id)
                                            : url('/admin/reminders/' . ($remRow->id ?? 0) . '/resend');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $pName }}</div>
                                            <div class="small pulih-text-secondary text-break">{{ $targetMail }}</div>
                                        </td>
                                        <td>
                                            <div class="fw-bold pulih-text-primary">{{ $remRow->subjek ?? 'Pengingat Jadwal Kontrol' }}</div>
                                            @if (! empty($remRow->isi_pesan))
                                                <div class="small pulih-text-secondary text-truncate pulih-max-note" title="{{ $remRow->isi_pesan }}">
                                                    {{ Str::limit(preg_replace('/\s+/', ' ', (string) $remRow->isi_pesan) ?? '', 75) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($isSent)
                                                <span class="pulih-status-chip pulih-badge-success">
                                                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Terkirim
                                                </span>
                                            @elseif ($isFailed)
                                                <span class="pulih-status-chip pulih-badge-danger">
                                                    <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Gagal
                                                </span>
                                            @else
                                                <span class="pulih-status-chip pulih-badge-warning">
                                                    <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Antrean
                                                </span>
                                            @endif
                                        </td>
                                        <td class="small pulih-text-secondary pulih-font-readable">
                                            {{ $formatDateShort($remRow->dikirim_pada ?? $remRow->created_at ?? null) }}
                                        </td>
                                        <td class="text-end">
                                            @if ($isFailed || $isStuck)
                                                {{-- Tombol Kirim Ulang (POST admin.reminders.resend) --}}
                                                <form method="POST" action="{{ $resendAction }}" class="d-inline" data-pulih-admin-form>
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="pulih-table-btn pulih-table-btn--danger"
                                                        data-pulih-submit-btn
                                                        title="Kirim ulang email pengingat ke {{ $targetMail }}"
                                                    >
                                                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                                                        <span data-pulih-submit-label>Kirim Ulang</span>
                                                    </button>
                                                </form>
                                            @elseif ($isSent)
                                                <span class="small fw-semibold text-success">
                                                    <i class="bi bi-check2-all me-1" aria-hidden="true"></i>Selesai
                                                </span>
                                            @else
                                                <span class="small pulih-text-secondary">Menunggu</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($isPaginated && method_exists($reminderItems, 'hasPages') && $reminderItems->hasPages())
                        <div class="p-3 border-top">
                            {{ $reminderItems->withQueryString()->links() }}
                        </div>
                    @endif
                @else
                    <div class="p-4 p-lg-5 text-center">
                        <div class="pulih-icon-badge pulih-icon-badge--pink mx-auto mb-3">
                            <i class="bi bi-envelope-open" aria-hidden="true"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-1">Belum ada riwayat pengiriman email</h3>
                        <p class="small pulih-text-secondary mb-3">
                            @if ($activeStatusFilter !== 'all')
                                Tidak ada log pengiriman dengan status terpilih.
                            @else
                                Setiap pengingat yang dikirim melalui formulir di samping akan tercatat statusnya di tabel ini.
                            @endif
                        </p>
                        @if ($activeStatusFilter !== 'all')
                            <a href="{{ $remindersIndexUrl }}" class="btn-pulih-soft pulih-link-pill">Tampilkan Semua Log</a>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
    </div>
@endsection
