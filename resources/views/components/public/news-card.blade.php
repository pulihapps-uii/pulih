@props([
    'category' => 'Pengumuman',
    'categoryKey' => 'pengumuman',
    'tone' => 'neutral',
    'icon' => 'bi-megaphone-fill',
    'date' => '[Tanggal Publikasi Resmi]',
    'title',
    'excerpt',
    'fullContent' => null,
    'readTime' => null,
])

@php
    $badgeClass = match ($tone) {
        'success' => 'pulih-badge-success',
        'warning' => 'pulih-badge-warning',
        'danger' => 'pulih-badge-danger',
        default => 'pulih-badge-indigo',
    };
@endphp

<article
    {{ $attributes->merge(['class' => 'pk-news-card']) }}
    data-pk-filter-item
    data-pk-category="{{ $categoryKey }}"
    data-pk-search="{{ mb_strtolower($title . ' ' . $category . ' ' . $excerpt) }}"
>
    <div class="pk-news-card-media">
        <span class="pulih-pill-badge {{ $badgeClass }} small">
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
            <span>{{ $category }}</span>
        </span>

        <span class="pulih-icon-badge pulih-icon-badge--sm bg-white border pulih-text-primary" aria-hidden="true">
            <i class="bi {{ $icon }} text-primary"></i>
        </span>
    </div>

    <div class="pk-news-card-body">
        <div class="pk-news-card-meta">
            <span class="d-inline-flex align-items-center gap-1">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                <span>{{ $date }}</span>
            </span>
            @if ($readTime)
                <span class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-clock" aria-hidden="true"></i>
                    <span>{{ $readTime }}</span>
                </span>
            @endif
        </div>

        <h3 class="pk-news-card-title">{{ $title }}</h3>
        <p class="pk-news-card-excerpt">{{ $excerpt }}</p>

        <div class="mt-auto pt-2">
            <button
                type="button"
                class="btn-pulih-soft btn-sm w-100 justify-content-between"
                data-pk-news-trigger
                data-news-category="{{ $category }}"
                data-news-date="{{ $date }}"
                data-news-title="{{ $title }}"
                data-news-content="{{ $fullContent ?? $excerpt }}"
            >
                <span>Baca Selengkapnya</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</article>
