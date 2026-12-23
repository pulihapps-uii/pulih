{{-- Tanggal, jam, poli, dan catatan. $s: jadwal (null = baru), $key: penanda form --}}
@php
    $isThis = old('_form') === $key;
    $value = static fn (string $field, $default = '') => $isThis ? old($field) : $default;
    $error = static fn (string $field) => $isThis ? $errors->first($field) : '';
@endphp
<input type="hidden" name="_form" value="{{ $key }}">
<div class="row g-3">
    <div class="col-7">
        <label for="{{ $key }}_tanggal" class="form-label pulih-field-label">Tanggal Kontrol</label>
        <input type="date" id="{{ $key }}_tanggal" name="tanggal_kontrol" min="{{ today()->toDateString() }}" required
            value="{{ $value('tanggal_kontrol', $s?->tanggal_kontrol?->format('Y-m-d')) }}"
            class="form-control pulih-form-control {{ $error('tanggal_kontrol') ? 'is-invalid' : '' }}">
        <div class="pulih-field-error">{{ $error('tanggal_kontrol') }}</div>
    </div>
    <div class="col-5">
        <label for="{{ $key }}_waktu" class="form-label pulih-field-label">Jam (WIB)</label>
        <input type="time" id="{{ $key }}_waktu" name="waktu_kontrol" required
            value="{{ $value('waktu_kontrol', $s?->waktu_kontrol ?? '08:30') }}"
            class="form-control pulih-form-control {{ $error('waktu_kontrol') ? 'is-invalid' : '' }}">
        <div class="pulih-field-error">{{ $error('waktu_kontrol') }}</div>
    </div>
    <div class="col-12">
        <label for="{{ $key }}_poli" class="form-label pulih-field-label">Poli / Layanan</label>
        <input type="text" id="{{ $key }}_poli" name="poli_layanan" maxlength="100" list="poliChoices" required
            value="{{ $value('poli_layanan', $s?->poli_layanan) }}" placeholder="Misal: Poli Penyakit Dalam"
            class="form-control pulih-form-control {{ $error('poli_layanan') ? 'is-invalid' : '' }}">
        <div class="pulih-field-error">{{ $error('poli_layanan') }}</div>
    </div>
    <div class="col-12">
        <label for="{{ $key }}_catatan" class="form-label pulih-field-label">Catatan persiapan <span class="fw-normal">(opsional)</span></label>
        <textarea id="{{ $key }}_catatan" name="catatan" rows="3" maxlength="2000" class="form-control pulih-form-control">{{ $value('catatan', $s?->catatan) }}</textarea>
        <div class="pulih-field-hint mt-1">Terlihat oleh pasien. Jangan tulis diagnosis atau hasil lab.</div>
    </div>
</div>
