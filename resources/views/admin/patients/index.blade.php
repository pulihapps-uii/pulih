@extends('layouts.admin')

@section('title', 'Data Pasien')

@section('content')
    <section class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="pulih-page-title mb-1">Data Pasien</h1>
            <p class="pulih-text-secondary mb-0">{{ $patients->total() }} pasien {{ $search !== '' ? 'ditemukan' : 'terdaftar' }}</p>
        </div>
        <button type="button" class="btn-pulih-primary" data-bs-toggle="modal" data-bs-target="#patientNew">
            <i class="bi bi-person-plus" aria-hidden="true"></i><span>Daftarkan Pasien</span>
        </button>
    </section>

    <form method="GET" action="{{ route('admin.patients.index') }}" role="search" class="d-flex gap-2 mb-3" style="max-width: 440px">
        <input type="search" name="search" value="{{ $search }}" class="form-control pulih-form-control"
            placeholder="Cari nama, NIK, atau email" aria-label="Cari data pasien">
        <button type="submit" class="btn-pulih-soft">Cari</button>
    </form>

    <div class="pulih-card overflow-hidden">
        @if ($patients->isEmpty())
            <p class="text-center p-5 mb-0">
                {{ $search !== '' ? 'Tidak ada pasien yang cocok dengan "'.$search.'".' : 'Belum ada pasien terdaftar.' }}
            </p>
        @else
            <div class="table-responsive">
                <table class="table pulih-admin-table pulih-stack align-middle mb-0">
                    <thead>
                        <tr><th>Nama</th><th>NIK</th><th>Kontak</th><th>Kontrol berikutnya</th><th>Akun</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($patients as $patient)
                            @php
                                $next = $patient->controlSchedules->first();
                                $active = $patient->account?->status === 'active';
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold pulih-text-primary">{{ $patient->nama_lengkap }}</div>
                                    <div class="small">{{ $patient->tanggal_lahir?->locale('id')->translatedFormat('j M Y') }}</div>
                                </td>
                                <td data-label="NIK" class="text-nowrap" title="NIK lengkap ada di form Ubah">&bull;&bull;&bull;&bull; {{ substr($patient->nik, -4) }}</td>
                                <td>
                                    <div class="text-break">{{ $patient->email }}</div>
                                    <div class="small">{{ $patient->no_hp }}</div>
                                </td>
                                <td data-label="Kontrol berikutnya" class="text-nowrap">
                                    @if ($next)
                                        <div>{{ $next->tanggal_kontrol->locale('id')->translatedFormat('D, j M Y') }}</div>
                                        <div class="small">{{ $next->waktu_kontrol }} WIB</div>
                                    @else
                                        Belum ada
                                    @endif
                                </td>
                                <td><span class="pulih-status-chip {{ $active ? 'pulih-badge-success' : 'pulih-badge-danger' }}">{{ $active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="pulih-table-btn" data-bs-toggle="modal" data-bs-target="#patient{{ $patient->id }}">Ubah</button>
                                        <a class="pulih-table-btn" href="{{ route('admin.schedules.index', ['id_pasien' => $patient->id]) }}">Jadwal</a>
                                        <a class="pulih-table-btn" href="{{ route('admin.reminders.index', ['id_pasien' => $patient->id]) }}">Email</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($patients->hasPages())
                <div class="p-3 border-top">{{ $patients->links() }}</div>
            @endif
        @endif
    </div>

    {{-- Dialog daftar pasien baru --}}
    <div class="modal fade" id="patientNew" tabindex="-1" aria-labelledby="patientNewTitle" aria-hidden="true" @if (old('_form') === 'new') data-pulih-open @endif>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <form method="POST" action="{{ route('admin.patients.store') }}" class="modal-content" data-pulih-admin-form novalidate>
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="patientNewTitle">Daftarkan Pasien</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="pulih-auto-account-badge">Akun pasien otomatis dibuat dan aktif setelah disimpan.</p>
                    @include('admin.patients._fields', ['p' => null, 'key' => 'new'])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-pulih-soft" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn-pulih-primary" data-pulih-submit-btn><span data-pulih-submit-label>Simpan Pasien</span></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Dialog ubah data, satu per pasien di halaman ini --}}
    @foreach ($patients as $patient)
        @php $active = $patient->account?->status === 'active'; @endphp
        <div class="modal fade" id="patient{{ $patient->id }}" tabindex="-1" aria-label="Ubah data {{ $patient->nama_lengkap }}" aria-hidden="true" @if (old('_form') === 'edit'.$patient->id) data-pulih-open @endif>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Ubah Data Pasien</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editPatient{{ $patient->id }}" method="POST" action="{{ route('admin.patients.update', $patient->id) }}" data-pulih-admin-form novalidate>
                            @csrf
                            @method('PUT')
                            @include('admin.patients._fields', ['p' => $patient, 'key' => 'edit'.$patient->id])
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.patients.destroy', $patient->id) }}" class="m-0"
                            data-pulih-confirm="Hapus pasien {{ $patient->nama_lengkap }} beserta akunnya? Tindakan ini tidak bisa dikembalikan.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-pulih-danger">Hapus Pasien</button>
                        </form>
                        <form method="POST" action="{{ route('admin.patients.account', $patient->id) }}" class="m-0"
                            @if ($active) data-pulih-confirm="Nonaktifkan akun {{ $patient->nama_lengkap }}? Pasien tidak bisa masuk ke portal sampai diaktifkan lagi." @endif>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $active ? 'inactive' : 'active' }}">
                            <button type="submit" class="{{ $active ? 'btn-pulih-danger' : 'btn-pulih-soft' }}">{{ $active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}</button>
                        </form>
                        </div>
                        <button type="submit" form="editPatient{{ $patient->id }}" class="btn-pulih-primary">Simpan Perubahan</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
