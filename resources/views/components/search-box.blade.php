@props(['action', 'value' => '', 'placeholder', 'label', 'resetUrl'])
<form method="GET" action="{{ $action }}" role="search" {{ $attributes }}>
    {{-- Untuk input tersembunyi, misalnya filter status. --}}
    {{ $slot }}
    <div class="pulih-search-box">
        <span class="pulih-search-icon" aria-hidden="true"><i class="bi bi-search"></i></span>
        <input type="search" name="search" value="{{ $value }}" class="form-control pulih-search-input"
            placeholder="{{ $placeholder }}" aria-label="{{ $label }}">
        @if ((string) $value !== '')
            <a href="{{ $resetUrl }}" class="pulih-search-clear" aria-label="Hapus pencarian" title="Hapus pencarian"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
        @endif
        <button type="submit" class="btn-pulih-primary pulih-search-submit">Cari</button>
    </div>
</form>
