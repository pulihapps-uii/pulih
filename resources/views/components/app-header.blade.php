@props(['id', 'home', 'subtitle', 'items', 'name', 'role', 'initials', 'avatar' => null, 'profile', 'logout'])
<header class="pulih-topbar">
    <div class="pulih-container pulih-topbar-row">
        <button type="button" class="pulih-hamburger-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#{{ $id }}" aria-controls="{{ $id }}" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="pulih-hamburger-icon" aria-hidden="true"><i></i><i></i><i></i></span>
        </button>
        <a href="{{ $home }}" class="pulih-brand">
            <x-brand-mark />
            <span class="pulih-brand-text">
                <span class="pulih-brand-title">PULIH</span>
                <span class="pulih-brand-subtitle">{{ $subtitle }}</span>
            </span>
        </a>
        <nav class="pulih-desktop-nav d-none d-lg-flex" aria-label="Navigasi utama">
            @foreach ($items as $item)
                <a href="{{ $item['url'] }}" class="pulih-nav-link {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                    <span>{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))<span class="badge rounded-pill text-bg-danger">{{ $item['badge'] }}</span>@endif
                </a>
            @endforeach
        </nav>
        <button type="button" class="pulih-avatar-btn pulih-avatar-btn--desktop" data-bs-toggle="modal" data-bs-target="#{{ $profile }}" aria-label="Buka profil {{ $name }}">
            @if ($avatar)<img src="{{ $avatar }}" alt="" class="pulih-admin-avatar-img" referrerpolicy="no-referrer">
            @else<span class="pulih-avatar-circle">{{ $initials }}</span>@endif
            <span class="pulih-profile-meta d-none d-xl-flex">
                <span class="pulih-profile-name">{{ $name }}</span>
                <span class="pulih-profile-role">{{ $role }}</span>
            </span>
            <i class="bi bi-chevron-down d-none d-lg-inline" aria-hidden="true"></i>
        </button>
    </div>
</header>
<div class="offcanvas offcanvas-top pulih-offcanvas d-lg-none" tabindex="-1" id="{{ $id }}" aria-label="Menu navigasi">
    <div class="offcanvas-body d-flex flex-column">
        <nav class="pulih-drawer-nav" aria-label="Menu navigasi HP">
            @foreach ($items as $item)
                <a href="{{ $item['url'] }}" class="pulih-drawer-link {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                    <span class="pulih-drawer-link-icon"><i class="bi {{ $item['icon'] }}" aria-hidden="true"></i></span>
                    <span>{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))<span class="badge rounded-pill text-bg-danger ms-auto">{{ $item['badge'] }}</span>@endif
                </a>
            @endforeach
        </nav>
        <div class="pulih-drawer-footer">
            <form method="POST" action="{{ $logout }}" class="m-0">@csrf
                <button type="submit" class="pulih-drawer-logout-btn"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Keluar</span></button>
            </form>
        </div>
    </div>
</div>
