@props([
    'icon' => null,
    'title' => null,
    'badge' => null,
    'badgeTone' => 'neutral',
    'accent' => false,
    'tinted' => false,
])

@php
    $badgeClass = match ($badgeTone) {
        'success' => 'pulih-badge-success',
        'warning' => 'pulih-badge-warning',
        'danger' => 'pulih-badge-danger',
        default => 'pulih-badge-indigo',
    };
@endphp

<div {{ $attributes->merge(['class' => 'pk-info-card' . ($accent ? ' pk-info-card--accent' : '') . ($tinted ? ' pk-info-card--tinted' : '')]) }}>
    @if ($icon || $title || $badge)
        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-3 min-w-0">
                @if ($icon)
                    <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
                        <i class="bi {{ $icon }}"></i>
                    </span>
                @endif
                @if ($title)
                    <h3 class="h5 fw-bold mb-0 pulih-text-primary">{{ $title }}</h3>
                @endif
            </div>

            @if ($badge)
                <span class="pulih-pill-badge {{ $badgeClass }} small flex-shrink-0">{{ $badge }}</span>
            @endif
        </div>
    @endif

    <div class="flex-grow-1">
        {{ $slot }}
    </div>
</div>
