@extends('layouts.admin')

@section('title', 'Jadwal Kontrol')

@php
    $search = trim((string) ($search ?? ''));
    $preselected = (string) (old('_form') === 'new' ? old('id_pasien') : request()->query('id_pasien', ''));
    $tabs = ['' => 'Semua', 'scheduled' => 'Terjadwal', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $chips = [
        'scheduled' => ['Terjadwal', 'pulih-badge-indigo'],
        'completed' => ['Selesai', 'pulih-badge-success'],
        'cancelled' => ['Dibatalkan', 'pulih-badge-danger'],
    ];
@endphp

@section('content')
    <section class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="pulih-page-title mb-1">Jadwal Kontrol</h1>
            <p class="pulih-text-secondary mb-0">{{ $schedules->total() }} jadwal</p>
        </div>
        <button type="button" class="btn-pulih-primary" data-bs-toggle="modal" data-bs-target="#scheduleNew">
            <i class="bi bi-calendar-plus" aria-hidden="true"></i><span>Tambah Jadwal</span>
        </button>
    </section>

    @php $changeRequests = $changeRequests ?? collect(); @endphp
    @if ($changeRequests->isNotEmpty())
        <section class="pulih-card overflow-hidden mb-4" aria-label="Permintaan pasien">
            <h2 class="h6 fw-bold p-3 mb-0">Permintaan pasien menunggu keputusan ({{ $changeRequests->count() }})</h2>
            <div class="table-responsive">
                <table class="table pulih-admin-table pulih-stack align-middle mb-0">
                    <thead>
                        <tr><th>Pasien</th><th>Jadwal sekarang</th><th>Permintaan</th><th>Alasan</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($changeRequests as $change)
                            <tr>
                                <td>
                                    <div class="fw-bold pulih-text-primary">{{ $change->schedule->patient?->nama_lengkap ?? '-' }}</div>
                                    <div class="small">{{ $change->schedule->poli_layanan }}</div>
                                </td>
                                <td>{{ $change->schedule->tanggal_kontrol->locale('id')->translatedFormat('D, j M Y') }}, {{ $change->schedule->waktu_kontrol }}</td>
                                <td>
                                    @if ($change->jenis === 'cancel')
                                        <span class="pulih-status-chip pulih-badge-danger">Batalkan</span>
                                    @else
                                        <span class="pulih-status-chip pulih-badge-indigo">Ganti ke</span>
                                        <div class="fw-semibold">{{ $change->tanggal_baru->locale('id')->translatedFormat('D, j M Y') }}, {{ $change->waktu_baru }}</div>
                                    @endif
                                </td>
                                <td class="small">{{ $change->alasan }}</td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <form method="POST" action="{{ route('admin.requests.approve', $change->id) }}" class="m-0" data-pulih-admin-form
                                            data-pulih-confirm="Setujui permintaan {{ $change->schedule->patient?->nama_lengkap }}?">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="pulih-table-btn" data-pulih-submit-btn>Setujui</button>
                                        </form>
                                        <button type="button" class="pulih-table-btn pulih-table-btn--danger" data-bs-toggle="modal" data-bs-target="#reject{{ $change->id }}">Tolak</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @foreach ($changeRequests as $change)
            <div class="modal fade" id="reject{{ $change->id }}" tabindex="-1" aria-label="Tolak permintaan" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('admin.requests.reject', $change->id) }}" class="modal-content" data-pulih-admin-form>
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <h2 class="modal-title h5">Tolak Permintaan</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p>Jadwal {{ $change->schedule->patient?->nama_lengkap }} tidak berubah.</p>
                            <label for="rejectNote{{ $change->id }}" class="form-label pulih-field-label">Catatan untuk pasien <span class="fw-normal">(opsional)</span></label>
                            <textarea id="rejectNote{{ $change->id }}" name="catatan_admin" rows="3" maxlength="500" class="form-control pulih-form-control"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn-pulih-soft" data-bs-dismiss="modal">Tutup</button>
                            <button type="submit" class="btn-pulih-danger">Tolak</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <nav class="d-flex flex-wrap gap-2" aria-label="Filter status">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.schedules.index', array_filter(['status' => $key, 'search' => $search])) }}"
                    class="pulih-filter-pill {{ (string) $status === (string) $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.schedules.index') }}" role="search" class="d-flex gap-2">
            @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
            <input type="search" name="search" value="{{ $search }}" class="form-control pulih-form-control" placeholder="Cari nama atau poli" aria-label="Cari jadwal">
            <button type="submit" class="btn-pulih-soft">Cari</button>
        </form>
    </div>

    <div class="pulih-card overflow-hidden">
        @if ($schedules->isEmpty())
            <p class="text-center p-5 mb-0">Belum ada jadwal yang cocok.</p>
        @else
            <div class="table-responsive">
                <table class="table pulih-admin-table pulih-stack align-middle mb-0">
                    <thead>
                        <tr><th>Waktu</th><th>Pasien</th><th>Poli &amp; catatan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            @php [$label, $chip] = $chips[$schedule->status] ?? [$schedule->status, 'pulih-badge-indigo']; @endphp
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-bold pulih-text-primary">{{ $schedule->tanggal_kontrol->locale('id')->translatedFormat('D, j M Y') }}</div>
                                    <div class="small">{{ $schedule->waktu_kontrol }} WIB</div>
                                </td>
                                <td>{{ $schedule->patient?->nama_lengkap ?? '-' }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $schedule->poli_layanan }}</div>
                                    <div class="small">{{ \Illuminate\Support\Str::limit($schedule->catatan, 70) }}</div>
                                </td>
                                <td><span class="pulih-status-chip {{ $chip }}">{{ $label }}</span></td>
                                <td>
                                    @if ($schedule->status === 'scheduled')
                                        <div class="d-flex gap-2">
                                            <button type="button" class="pulih-table-btn" data-bs-toggle="modal" data-bs-target="#done{{ $schedule->id }}">Tandai Selesai</button>
                                            <button type="button" class="pulih-table-btn" data-bs-toggle="modal" data-bs-target="#edit{{ $schedule->id }}">Ubah</button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($schedules->hasPages())
                <div class="p-3 border-top">{{ $schedules->links() }}</div>
            @endif
        @endif
    </div>

    <datalist id="poliChoices">
        @foreach (['Poli Penyakit Dalam', 'Kontrol PTM', 'Cek Tensi', 'Poli Jantung', 'Poli Umum'] as $choice)
            <option value="{{ $choice }}"></option>
        @endforeach
    </datalist>

    <div class="modal fade" id="scheduleNew" tabindex="-1" aria-label="Tambah jadwal kontrol" aria-hidden="true"
        @if (old('_form') === 'new' || request()->filled('id_pasien')) data-pulih-open @endif>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="modal-content" data-pulih-admin-form novalidate>
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5">Tambah Jadwal Kontrol</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label for="id_pasien" class="form-label pulih-field-label">Pasien</label>
                    <select id="id_pasien" name="id_pasien" class="form-select pulih-form-control mb-1" required>
                        <option value="">Pilih pasien</option>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected($preselected === (string) $patient->id)>{{ $patient->nama_lengkap }} (&bull;&bull;&bull;&bull; {{ substr($patient->nik, -4) }})</option>
                        @endforeach
                    </select>
                    <div class="pulih-field-error mb-3">{{ old('_form') === 'new' ? $errors->first('id_pasien') : '' }}</div>
                    @include('admin.schedules._fields', ['s' => null, 'key' => 'new'])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-pulih-soft" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn-pulih-primary" data-pulih-submit-btn><span data-pulih-submit-label>Simpan Jadwal</span></button>
                </div>
            </form>
        </div>
    </div>

    @foreach ($schedules as $schedule)
        @continue($schedule->status !== 'scheduled')

        <div class="modal fade" id="done{{ $schedule->id }}" tabindex="-1" aria-label="Tandai jadwal selesai" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.schedules.complete', $schedule->id) }}" class="modal-content" data-pulih-admin-form>
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h5">Tandai Selesai</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p>{{ $schedule->patient?->nama_lengkap }}, {{ $schedule->poli_layanan }}. Jadwal akan pindah ke Riwayat Kontrol pasien.</p>
                        <label for="note{{ $schedule->id }}" class="form-label pulih-field-label">Catatan <span class="fw-normal">(opsional)</span></label>
                        <textarea id="note{{ $schedule->id }}" name="catatan" rows="3" maxlength="2000" class="form-control pulih-form-control">{{ $schedule->catatan }}</textarea>
                        <div class="pulih-field-hint mt-1">Terlihat oleh pasien. Jangan tulis diagnosis atau hasil lab.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-pulih-soft" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn-pulih-primary">Tandai Selesai</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="edit{{ $schedule->id }}" tabindex="-1" aria-label="Ubah jadwal kontrol" aria-hidden="true" @if (old('_form') === 'edit'.$schedule->id) data-pulih-open @endif>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Ubah Jadwal: {{ $schedule->patient?->nama_lengkap }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editSchedule{{ $schedule->id }}" method="POST" action="{{ route('admin.schedules.update', $schedule->id) }}" data-pulih-admin-form novalidate>
                            @csrf
                            @method('PUT')
                            @include('admin.schedules._fields', ['s' => $schedule, 'key' => 'edit'.$schedule->id])
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <form method="POST" action="{{ route('admin.schedules.cancel', $schedule->id) }}" class="m-0"
                            data-pulih-confirm="Batalkan jadwal {{ $schedule->patient?->nama_lengkap }}? Tindakan ini tidak bisa dikembalikan.">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-pulih-danger">Batalkan Jadwal</button>
                        </form>
                        <button type="submit" form="editSchedule{{ $schedule->id }}" class="btn-pulih-primary">Simpan Perubahan</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
