@props(['status', 'overdue' => false])
@php
    [$label, $warna] = $overdue ? ['Belum dikonfirmasi', 'pulih-badge-warning'] : ([
        'completed' => ['Selesai', 'pulih-badge-success'],
        'scheduled' => ['Terjadwal', 'pulih-badge-indigo'],
        'cancelled' => ['Dibatalkan', 'pulih-badge-danger'],
    ][$status] ?? [$status, 'pulih-badge-indigo']);
@endphp
<span class="pulih-status-chip {{ $warna }}">{{ $label }}</span>
