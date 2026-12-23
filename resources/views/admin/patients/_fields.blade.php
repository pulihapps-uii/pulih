{{-- Isian data pasien, dipakai dialog Daftarkan dan Ubah. $p: pasien (null = baru), $key: penanda form --}}
@php
    $isThis = old('_form') === $key;
    $value = static fn (string $field, $default = '') => $isThis ? old($field) : $default;
    $fields = [
        ['nama_lengkap', 'Nama Lengkap', 'text', 'col-12', $p?->nama_lengkap, 'Sesuai KTP'],
        ['tanggal_lahir', 'Tanggal Lahir', 'date', 'col-sm-6', $p?->tanggal_lahir?->format('Y-m-d'), ''],
        ['nik', 'NIK (16 angka)', 'text', 'col-sm-6', $p?->nik, '16 angka NIK'],
        ['email', 'Email', 'email', 'col-sm-6', $p?->email, 'pasien@contoh.com'],
        ['no_hp', 'No. HP', 'tel', 'col-sm-6', $p?->no_hp, '0812xxxxxxxx'],
    ];
@endphp
<input type="hidden" name="_form" value="{{ $key }}">
<div class="row g-3">
    @foreach ($fields as [$field, $label, $type, $width, $current, $placeholder])
        <div class="col-12 {{ $width }}">
            <label for="{{ $key }}_{{ $field }}" class="form-label pulih-field-label">{{ $label }}</label>
            <input type="{{ $type }}" id="{{ $key }}_{{ $field }}" name="{{ $field }}" value="{{ $value($field, $current) }}"
                class="form-control pulih-form-control {{ $isThis && $errors->has($field) ? 'is-invalid' : '' }}"
                placeholder="{{ $placeholder }}" required
                @if ($type === 'date') max="{{ now()->toDateString() }}" @endif
                @if ($field === 'nik') inputmode="numeric" maxlength="16" data-pulih-numeric-only @endif>
            @if ($isThis && $errors->has($field))
                <div class="pulih-field-error mt-1">{{ $errors->first($field) }}</div>
            @endif
        </div>
    @endforeach
    <div class="col-12">
        <label for="{{ $key }}_alamat" class="form-label pulih-field-label">Alamat</label>
        <textarea id="{{ $key }}_alamat" name="alamat" rows="2" required
            class="form-control pulih-form-control {{ $isThis && $errors->has('alamat') ? 'is-invalid' : '' }}">{{ $value('alamat', $p?->alamat) }}</textarea>
        @if ($isThis && $errors->has('alamat'))
            <div class="pulih-field-error mt-1">{{ $errors->first('alamat') }}</div>
        @endif
    </div>
    <div class="col-12">
        <label for="{{ $key }}_catatan_admin" class="form-label pulih-field-label">Catatan Administrasi <span class="fw-normal">(opsional)</span></label>
        <textarea id="{{ $key }}_catatan_admin" name="catatan_admin" rows="2" class="form-control pulih-form-control">{{ $value('catatan_admin', $p?->catatan_admin) }}</textarea>
        <div class="pulih-field-hint mt-1">Hanya terlihat oleh petugas.</div>
    </div>
</div>
