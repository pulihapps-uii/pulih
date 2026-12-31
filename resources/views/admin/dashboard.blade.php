@extends('layouts.admin')

@section('title', 'Dashboard Administrasi')

@php
    use Illuminate\Support\Str;

    $patientsUrl = route('admin.patients.index');
    $schedulesUrl = route('admin.schedules.index');
    $remindersUrl = route('admin.reminders.index');

    // Grafik butuh data `charts` dari backend. Bila backend belum diperbarui, bagian grafik tidak ditampilkan.
    $charts = $charts ?? null;
    $upcoming = collect($upcomingSchedules ?? []);

    $tiles = [
        ['Pasien terdaftar', $patientCount ?? 0, $charts ? $charts['newPatients'].' baru bulan ini' : 'Lihat data pasien', $patientsUrl],
        ['Jadwal mendatang', $charts['upcoming'] ?? $activeScheduleCount ?? 0, $charts ? $charts['nextWeek'].' di minggu depan' : 'Lihat jadwal', $schedulesUrl.'?status=scheduled'],
    ];
    if ($charts) {
        $tiles[] = ['Kontrol selesai', $charts['completedThisMonth'], 'Bulan ini', $schedulesUrl.'?status=completed'];
    }
    $failed = $reminderCounts['failed'] ?? 0;
    $tiles[] = ['Reminder gagal', $failed, $failed > 0 ? 'Perlu dikirim ulang' : 'Semua aman', $remindersUrl.'?status=failed'];

    $reminderParts = [
        ['Terkirim', $reminderCounts['sent'] ?? 0, 'sent'],
        ['Antrean', $reminderCounts['queued'] ?? 0, 'queued'],
        ['Gagal', $failed, 'failed'],
    ];
    $reminderTotal = array_sum(array_column($reminderParts, 1));
    $sentPercent = $reminderTotal > 0 ? (int) round($reminderParts[0][1] / $reminderTotal * 100) : 0;
@endphp

@section('content')
    <section class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="pulih-page-title mb-1">Dashboard</h1>
            <p class="pulih-text-secondary mb-0">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ $schedulesUrl }}" class="btn-pulih-soft">Tambah Jadwal</a>
            <a href="{{ $patientsUrl }}" class="btn-pulih-primary">Daftarkan Pasien</a>
        </div>
    </section>

    <section class="pulih-dash-tiles" aria-label="Ringkasan">
        @foreach ($tiles as [$label, $value, $note, $url])
            <a href="{{ $url }}" class="pulih-card pulih-stat">
                <span class="fw-medium">{{ $label }}</span>
                <strong>{{ $value }}</strong>
                <span>{{ $note }}</span>
            </a>
        @endforeach
    </section>

    @if ($charts)
        <div class="pulih-dash-main">
            {{-- Grafik batang, digambar oleh resources/js/dashboard.js --}}
            <section class="pulih-card pulih-dash-card" aria-labelledby="visitsHeading" data-pulih-visits>
                <script type="application/json">@json($charts['visits'])</script>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <h2 id="visitsHeading" class="pulih-dash-title">Kunjungan kontrol</h2>
                    <div class="pulih-segment" role="group" aria-label="Pilih periode">
                        <button type="button" data-period="days" aria-pressed="true">7 hari</button>
                        <button type="button" data-period="weeks" aria-pressed="false">4 minggu</button>
                        <button type="button" data-period="months" aria-pressed="false">6 bulan</button>
                        @if (! empty($charts['visits']['year']))
                            <button type="button" data-period="year" aria-pressed="false">1 tahun</button>
                        @endif
                    </div>
                </div>
                <div class="pulih-visit-totals" aria-live="polite">
                    <span><i class="is-completed"></i><strong data-total="completed">0</strong> selesai</span>
                    <span><i class="is-cancelled"></i><strong data-total="cancelled">0</strong> dibatalkan</span>
                </div>
                <div class="pulih-visit-plot" data-plot></div>
            </section>

            <section class="pulih-dash-today" aria-labelledby="todayHeading">
                <div>
                    <h2 id="todayHeading" class="pulih-dash-title">Hari ini</h2>
                    @if ($charts['today']['total'] > 0)
                        <p class="pulih-today-count"><strong>{{ $charts['today']['completed'] }}</strong> dari {{ $charts['today']['total'] }} kontrol selesai</p>
                        <div class="pulih-today-track"><span style="width: {{ $charts['today']['completed'] / $charts['today']['total'] * 100 }}%"></span></div>
                    @else
                        <p class="mt-2 mb-0">Tidak ada jadwal kontrol hari ini.</p>
                    @endif
                </div>
                <div>
                    <h3 class="pulih-today-subtitle">Jadwal terdekat</h3>
                    @forelse ($upcoming->take(3) as $item)
                        <a href="{{ $schedulesUrl.'?'.http_build_query(['status' => 'scheduled', 'search' => $item->patient?->nama_lengkap]) }}" class="pulih-today-row">
                            <b>
                                {{ $item->waktu_kontrol }}
                                @unless ($item->tanggal_kontrol->isToday())
                                    <small>{{ $item->tanggal_kontrol->locale('id')->translatedFormat('j M') }}</small>
                                @endunless
                            </b>
                            <span class="min-w-0">
                                <span class="d-block fw-semibold text-truncate">{{ $item->patient?->nama_lengkap ?? '-' }}</span>
                                <span class="d-block text-truncate">{{ $item->poli_layanan }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="mb-0">Belum ada jadwal mendatang.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="pulih-dash-details">
            @php $busiest = collect($charts['density'])->sortByDesc('total')->first(); @endphp
            <section class="pulih-card pulih-dash-card" aria-labelledby="densityHeading" data-pulih-density>
                <h2 id="densityHeading" class="pulih-dash-title">Kepadatan jadwal</h2>
                <p class="pulih-text-secondary mb-3">Makin tua, makin padat</p>
                {{-- Nama hari di luar area gulir, supaya selalu terlihat. --}}
                <div class="pulih-density-heads" aria-hidden="true">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $head)
                        <span class="pulih-density-head">{{ $head }}</span>
                    @endforeach
                </div>
                <div class="pulih-density-scroll" tabindex="0" role="region" aria-label="Kepadatan jadwal per tanggal, gulir ke bawah untuk minggu berikutnya">
                    <div class="pulih-density">
                        @foreach ($charts['density'] as $cell)
                            @if ($cell['total'] === null)
                                <span class="pulih-density-past">@if (! empty($cell['month']))<small>{{ $cell['month'] }}</small>@endif{{ $cell['day'] }}</span>
                            @else
                                @php $amount = $cell['total'] > 0 ? $cell['total'].' jadwal' : 'Kosong'; @endphp
                                <button type="button" class="is-level-{{ $cell['level'] }}" data-title="{{ $cell['title'] }}" data-amount="{{ $amount }}"
                                    aria-label="{{ $cell['title'] }}: {{ $amount }}">@if (! empty($cell['month']))<small>{{ $cell['month'] }}</small>@endif{{ $cell['day'] }}</button>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="pulih-density-readout" data-readout>
                    <span>{{ $busiest['total'] > 0 ? 'Terpadat: '.$busiest['title'] : 'Belum ada jadwal' }}</span>
                    <strong>{{ $busiest['total'] > 0 ? $busiest['total'].' jadwal' : '' }}</strong>
                </div>
            </section>

            <section class="pulih-card pulih-dash-card" aria-labelledby="servicesHeading">
                <h2 id="servicesHeading" class="pulih-dash-title">Poli paling ramai</h2>
                <p class="pulih-text-secondary mb-4">Selesai, 4 minggu terakhir</p>
                @forelse ($charts['services'] as $service)
                    <div class="pulih-service-bar">
                        <div class="d-flex justify-content-between gap-3">
                            <span class="fw-medium text-truncate">{{ $service['name'] }}</span>
                            <strong>{{ $service['total'] }}</strong>
                        </div>
                        <span style="width: {{ $service['total'] / $charts['services'][0]['total'] * 100 }}%"></span>
                    </div>
                @empty
                    <p class="pulih-text-secondary mb-0">Belum ada kontrol yang selesai.</p>
                @endforelse
            </section>

            <section class="pulih-card pulih-dash-card" aria-labelledby="reminderHeading" data-pulih-donut>
                <h2 id="reminderHeading" class="pulih-dash-title">Reminder email</h2>
                <p class="pulih-text-secondary mb-3">Total {{ $reminderTotal }} email</p>
                <div class="pulih-donut">
                    <svg viewBox="0 0 168 168" aria-hidden="true">
                        <circle class="is-track" cx="84" cy="84" r="71" />
                        @php $offset = 0; @endphp
                        @foreach ($reminderParts as [$label, $value, $key])
                            @continue($value === 0)
                            @php
                                $share = $value / $reminderTotal * 100;
                                // Sela tipis antarbagian, kecuali bila hanya ada satu bagian.
                                $length = $share >= 100 ? 100 : max($share - 1, 0.6);
                            @endphp
                            <circle class="is-{{ $key }}" data-part="{{ $key }}" cx="84" cy="84" r="71" pathLength="100"
                                stroke-dasharray="{{ round($length, 2) }} {{ round(100 - $length, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}" />
                            @php $offset += $share; @endphp
                        @endforeach
                    </svg>
                    <div data-center data-default-value="{{ $sentPercent }}%" data-default-label="terkirim">
                        <strong>{{ $sentPercent }}%</strong>
                        <span>terkirim</span>
                    </div>
                </div>
                <div class="pulih-donut-legend">
                    @foreach ($reminderParts as [$label, $value, $key])
                        <a href="{{ $remindersUrl }}?status={{ $key }}" data-part="{{ $key }}" data-value="{{ $value }}" data-label="{{ Str::lower($label) }}">
                            <i class="is-{{ $key }}"></i><span>{{ $label }}</span><strong>{{ $value }}</strong>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    @endif
@endsection
