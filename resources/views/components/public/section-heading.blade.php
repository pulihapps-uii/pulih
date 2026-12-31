@props([
    'eyebrow' => null,
    'eyebrowIcon' => null,
    'title',
    'description' => null,
    'headingId' => null,
    'split' => false,
])

<div class="pk-section-header {{ $split ? 'pk-section-header--split' : '' }}">
    <div>
        @if ($eyebrow)
            <span class="pk-section-eyebrow">
                @if ($eyebrowIcon)
                    <i class="bi {{ $eyebrowIcon }}" aria-hidden="true"></i>
                @endif
                <span>{{ $eyebrow }}</span>
            </span>
        @endif

        <h2 @if ($headingId) id="{{ $headingId }}" @endif class="pk-section-title">
            {{ $title }}
        </h2>

        @if ($description)
            <p class="pk-section-desc">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex-shrink-0">
            {{ $slot }}
        </div>
    @endif
</div>
