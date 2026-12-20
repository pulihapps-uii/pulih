@props([
    'icon' => 'bi-heart-pulse-fill',
    'title',
    'category' => 'Umum',
    'categoryKey' => 'umum',
    'description',
    'schedule' => '[Jadwal sesuai ketetapan resmi Puskesmas]',
    'linkUrl' => null,
    'linkLabel' => 'Lihat detail',
    'statusLabel' => null,
    'statusTone' => 'neutral',
])

@php
    $badgeClass = match ($statusTone) {
        'success' => 'pulih-badge-success',
        'warning' => 'pulih-badge-warning',
        'danger' => 'pulih-badge-danger',
        default => 'pulih-badge-indigo',
    };
@endphp

<article
    {{ $attributes->merge(['class' => 'pk-service-card']) }}
    data-pk-filter-item
    data-pk-category="{{ $categoryKey }}"
    data-pk-search="{{ mb_strtolower($title . ' ' . $category . ' ' . $description) }}"
>
    <div class="d-flex align-items-start justify-content-between gap-2">
        <span class="pk-service-card-icon" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>

        <span class="pulih-pill-badge {{ $badgeClass }} small">
            {{ $statusLabel ?? $category }}
        </span>
    </div>

    <h3 class="pk-service-card-title">{{ $title }}</h3>
    <p class="pk-service-card-desc">{{ $description }}</p>

    <div class="pk-service-card-footer">
        <span class="small fw-semibold pulih-text-muted d-inline-flex align-items-center gap-1">
            <i class="bi bi-clock" aria-hidden="true"></i>
            <span>{{ $schedule }}</span>
        </span>

        @if ($linkUrl)
            <a href="{{ $linkUrl }}" class="pk-text-link small flex-shrink-0">
                <span>{{ $linkLabel }}</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        @endif
    </div>
</article>
