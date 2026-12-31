@extends('layouts.patient')

@php
    use Illuminate\Support\Str;

    $scheduleObj = $schedule;
    $isCompleted = $schedule->status === 'completed';
    $isCancelled = $schedule->status === 'cancelled';
    $isOverdue = $schedule->isOverdue();
    $isPast = $isCompleted || $isCancelled || $isOverdue;

    $pageTitle = $isCompleted ? 'Detail Riwayat Kontrol' : 'Detail Jadwal Kontrol';
    $backUrl = $isPast ? route('patient.history.index') : route('patient.schedules.index');

    $poliName = trim((string) $schedule->poli_layanan) ?: 'Kontrol Kesehatan';

    $scheduleCarbon = $schedule->tanggal_kontrol;
    $dateFullLabel = $scheduleCarbon->copy()->locale('id')->translatedFormat('l, d F Y');
    $timeLabel = $schedule->waktu_kontrol ? $schedule->waktu_kontrol.' WIB' : '-';

    $relativeLabel = null;
    if (! $isPast) {
        $diffDays = (int) today()->diffInDays($scheduleCarbon->copy()->startOfDay(), false);
        $relativeLabel = match (true) {
            $diffDays === 0 => 'Hari Ini',
            $diffDays === 1 => 'Besok',
            $diffDays > 1 && $diffDays <= 60 => $diffDays.' Hari Lagi',
            default => null,
        };
    }

    $adminNote = trim((string) $schedule->catatan);

    // Pengingat email terbaru untuk jadwal ini
    $latestReminder = $reminders
        ->sortByDesc(fn ($reminder) => ($reminder->dikirim_pada ?? $reminder->created_at)?->getTimestamp() ?? 0)
        ->first();
    $latestReminderStatus = strtolower((string) ($latestReminder?->status_kirim ?? 'none'));
    $targetEmail = $latestReminder?->email_tujuan ?? $patient->email;
    $latestSentAt = ($latestReminder?->dikirim_pada ?? $latestReminder?->created_at)
        ?->copy()->locale('id')->translatedFormat('d F Y, H:i');
    $latestSentAt = $latestSentAt ? $latestSentAt.' WIB' : null;
@endphp

@section('title', $pageTitle)

@section('content')
    <div class="pulih-detail-narrow">
        <a href="{{ $backUrl }}" class="d-inline-flex align-items-center gap-2 fw-bold text-decoration-none mb-3 pulih-touch-target">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>{{ $isPast ? 'Kembali ke Riwayat' : 'Kembali ke Jadwal' }}
        </a>

        <article class="pulih-card overflow-hidden mb-3" aria-labelledby="detailServiceHeading">
            <header class="pulih-card-gradient pulih-next-card rounded-0">
                @if ($scheduleCarbon)
                    <div class="pulih-next-date">
                        <span>{{ $scheduleCarbon->copy()->locale('id')->translatedFormat('l') }}</span>
                        <strong>{{ $scheduleCarbon->day }}</strong>
                        <span>{{ $scheduleCarbon->copy()->locale('id')->translatedFormat('F') }}</span>
                    </div>
                @endif
                <div>
                    @if ($relativeLabel)
                        <div class="small fw-semibold mb-1">{{ $relativeLabel }}</div>
                    @endif
                    <h1 id="detailServiceHeading" class="h3 fw-bold text-white mb-0">{{ $poliName }}</h1>
                </div>
            </header>

            <div class="p-4">
                <dl class="pulih-detail-rows">
                    <dt>Hari dan tanggal</dt><dd>{{ $dateFullLabel }}</dd>
                    <dt>Jam</dt><dd>Pukul {{ $timeLabel }}</dd>
                    <dt>Status</dt><dd>{{ $isCompleted ? 'Selesai' : ($isCancelled ? 'Dibatalkan' : ($isOverdue ? 'Belum dikonfirmasi' : 'Terjadwal')) }}</dd>
                </dl>

                {{-- Catatan persiapan tidak berlaku lagi untuk jadwal yang dibatalkan. --}}
                @unless ($isCancelled)
                    <div class="pulih-side-meta p-3 mb-3">
                        <div class="fw-bold small mb-1">Catatan petugas</div>
                        <div>{{ $adminNote !== '' ? $adminNote : 'Belum ada catatan.' }}</div>
                    </div>
                @endunless

                <div class="d-flex align-items-center gap-3">
                    <span class="pulih-tile pulih-tile--aksen" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                    <div>
                        <div class="fw-bold small">
                            {{ match ($latestReminderStatus) {
                                'sent' => 'Pengingat email terkirim',
                                'queued' => 'Pengingat email dalam antrean',
                                'failed' => 'Pengingat email belum berhasil terkirim',
                                default => 'Pengingat email belum dikirim',
                            } }}
                        </div>
                        <div class="small pulih-text-secondary">
                            @if ($latestReminderStatus === 'sent' && $latestSentAt)
                                {{ $latestSentAt }}
                            @elseif ($targetEmail)
                                Tujuan: {{ $targetEmail }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </article>

        @php
            $changeRequest = $changeRequest ?? null;
            $canRequestChange = $canRequestChange ?? false;
            $isWaiting = $changeRequest?->status === 'pending';
        @endphp

        @if ($changeRequest)
            @php
                [$requestLabel, $requestChip] = [
                    'pending' => ['Menunggu persetujuan', 'pulih-badge-warning'],
                    'approved' => ['Disetujui', 'pulih-badge-success'],
                    'rejected' => ['Ditolak', 'pulih-badge-danger'],
                ][$changeRequest->status];
            @endphp
            <section class="pulih-card p-4 mb-3" aria-label="Permintaan Anda">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0">{{ $changeRequest->jenis === 'cancel' ? 'Permintaan pembatalan' : 'Permintaan ganti jadwal' }}</h2>
                    <span class="pulih-status-chip {{ $requestChip }}">{{ $requestLabel }}</span>
                </div>
                @if ($changeRequest->jenis === 'reschedule')
                    <div>Jadwal yang diminta: <strong>{{ $changeRequest->tanggal_baru->locale('id')->translatedFormat('l, d F Y') }}, pukul {{ $changeRequest->waktu_baru }} WIB</strong></div>
                @endif
                <div class="small pulih-text-secondary">Alasan Anda: {{ $changeRequest->alasan }}</div>
                @if ($changeRequest->catatan_admin)
                    <div class="small mt-1">Catatan petugas: {{ $changeRequest->catatan_admin }}</div>
                @endif
                @if ($isWaiting)
                    <div class="small mt-2">Jadwal di atas tetap berlaku sampai petugas menyetujui.</div>
                    <form method="POST" action="{{ route('patient.schedules.request.withdraw', $scheduleObj->id) }}" class="mt-3 mb-0"
                        data-pulih-confirm="Tarik permintaan ini? Jadwal Anda tidak berubah.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-pulih-soft">Tarik Permintaan</button>
                    </form>
                @endif
            </section>
        @endif

        @if ($canRequestChange)
            <div class="d-flex flex-wrap gap-2 mb-3">
                <button type="button" class="btn-pulih-primary" data-bs-toggle="modal" data-bs-target="#requestReschedule">Ajukan Ganti Jadwal</button>
                <button type="button" class="btn-pulih-danger" data-bs-toggle="modal" data-bs-target="#requestCancel">Ajukan Pembatalan</button>
            </div>
        @elseif (! $isCompleted && ! $isWaiting)
            <div class="pulih-info-strip">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>{{ $isCancelled ? 'Jadwal ini dibatalkan. Hubungi petugas administrasi untuk jadwal pengganti.' : 'Jadwal ini sudah lewat. Hubungi petugas administrasi untuk jadwal pengganti.' }}</span>
            </div>
        @endif
    </div>

    @if ($canRequestChange)
        @push('modals')
            @foreach (['reschedule' => ['requestReschedule', 'Ajukan Ganti Jadwal'], 'cancel' => ['requestCancel', 'Ajukan Pembatalan']] as $type => [$modalId, $modalTitle])
                @php $isThis = old('jenis') === $type; @endphp
                <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-label="{{ $modalTitle }}" aria-hidden="true" @if ($isThis && $errors->any()) data-pulih-open @endif>
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <form method="POST" action="{{ route('patient.schedules.request', $scheduleObj->id) }}" class="modal-content" data-pulih-admin-form novalidate>
                            @csrf
                            <input type="hidden" name="jenis" value="{{ $type }}">
                            <div class="modal-header">
                                <h2 class="modal-title h5">{{ $modalTitle }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                @if ($type === 'reschedule')
                                    <div class="row g-3 mb-3">
                                        <div class="col-7">
                                            <label for="tanggal_baru" class="form-label pulih-field-label">Tanggal baru</label>
                                            <input type="date" id="tanggal_baru" name="tanggal_baru" min="{{ today()->toDateString() }}" max="{{ today()->addMonthsNoOverflow(config('pulih.maks_bulan_kontrol', 6))->toDateString() }}" value="{{ old('tanggal_baru') }}" required class="form-control pulih-form-control">
                                            <div class="pulih-field-error">{{ $errors->first('tanggal_baru') }}</div>
                                        </div>
                                        <div class="col-5">
                                            <label for="waktu_baru" class="form-label pulih-field-label">Jam (WIB)</label>
                                            <input type="time" id="waktu_baru" name="waktu_baru" value="{{ old('waktu_baru', $scheduleObj->waktu_kontrol) }}" required class="form-control pulih-form-control">
                                            <div class="pulih-field-error">{{ $errors->first('waktu_baru') }}</div>
                                        </div>
                                    </div>
                                @else
                                    <p>Jadwal baru dibatalkan setelah petugas menyetujui.</p>
                                @endif
                                <label for="alasan_{{ $type }}" class="form-label pulih-field-label">Alasan</label>
                                <textarea id="alasan_{{ $type }}" name="alasan" rows="3" maxlength="500" required class="form-control pulih-form-control">{{ $isThis ? old('alasan') : '' }}</textarea>
                                <div class="pulih-field-error">{{ $isThis ? $errors->first('alasan') : '' }}</div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn-pulih-soft" data-bs-dismiss="modal">Tutup</button>
                                <button type="submit" class="btn-pulih-primary" data-pulih-submit-btn>Kirim Permintaan</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        @endpush
    @endif
@endsection
