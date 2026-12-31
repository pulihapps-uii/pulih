@props(['poli' => ''])
@php
    $ikon = [
        'Cek Tensi' => 'bi-activity',
        'Poli Jantung' => 'bi-heart-pulse',
        'Poli Penyakit Dalam' => 'bi-clipboard2-pulse',
        'Kontrol PTM' => 'bi-calendar2-check',
    ][$poli] ?? 'bi-hospital';
@endphp
<span class="pulih-tile" aria-hidden="true"><i class="bi {{ $ikon }}"></i></span>
