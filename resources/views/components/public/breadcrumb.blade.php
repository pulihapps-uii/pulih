@props([
    'title',
    'description' => null,
    'items' => [],
])

@php
    use Illuminate\Support\Facades\Route;
    $homeUrl = Route::has('public.home') ? route('public.home') : url('/puskesmas');
@endphp

<section class="pk-page-banner" aria-labelledby="pageBannerTitle">
    <div class="pulih-container">
        <nav aria-label="Breadcrumb">
            <ol class="pk-breadcrumb">
                <li class="pk-breadcrumb-item">
                    <a href="{{ $homeUrl }}">
                        <i class="bi bi-house-door-fill me-1" aria-hidden="true"></i>Beranda
                    </a>
                </li>
                @foreach ($items as $crumb)
                    <li class="pk-breadcrumb-item" aria-hidden="true">
                        <i class="bi bi-chevron-right small"></i>
                    </li>
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <li class="pk-breadcrumb-item">
                            <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                        </li>
                    @else
                        <li class="pk-breadcrumb-item is-current" aria-current="page">
                            {{ $crumb['label'] }}
                        </li>
                    @endif
                @endforeach
            </ol>
        </nav>

        <h1 id="pageBannerTitle" class="pk-page-banner-title">{{ $title }}</h1>

        @if ($description)
            <p class="pk-page-banner-desc">{{ $description }}</p>
        @endif
    </div>
</section>
