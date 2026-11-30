@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $me = auth()->user();
    $storeLogo = \App\Support\ImageField::url(\App\Models\Setting::get('store_logo'));
    $storeName = \App\Models\Setting::get('store_name_'.$locale) ?: __('admin.brand');
    $menu = [
        ['route' => 'doctor.home', 'active' => 'doctor.home', 'icon' => 'bi-grid', 'label' => __('visits.home')],
        ['route' => 'doctor.visits.create', 'active' => 'doctor.visits.create', 'icon' => 'bi-plus-circle', 'label' => __('visits.new')],
        ['route' => 'doctor.visits.index', 'active' => 'doctor.visits.index|doctor.visits.show|doctor.visits.edit', 'icon' => 'bi-journal-medical', 'label' => __('visits.my_visits')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('visits.panel')) | {{ $storeName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @if ($isRtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin.css') }}?v={{ filemtime(public_path('assets/admin/css/admin.css')) }}" rel="stylesheet">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @stack('styles')
</head>
<body class="doctor-panel">

<header id="header" class="header fixed-top d-flex align-items-center">
    <div class="d-flex align-items-center justify-content-between">
        <a href="{{ route('doctor.home') }}" class="logo d-flex align-items-center">
            @if ($storeLogo)
                <img src="{{ $storeLogo }}" alt="" class="logo-img">
            @else
                <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
            @endif
            <span class="d-none d-lg-block">{{ $storeName }}</span>
        </a>
        <i class="bi bi-list toggle-sidebar-btn"></i>
    </div>

    <div class="search-bar">
        <form class="search-form d-flex align-items-center" method="GET" action="{{ route('doctor.visits.index') }}" role="search">
            <input type="search" name="q" value="{{ request()->routeIs('doctor.visits.index') ? request('q') : '' }}" placeholder="{{ __('visits.search_placeholder') }}" aria-label="{{ __('admin.search') }}">
            <button type="submit" title="{{ __('admin.search') }}"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <nav class="header-nav ms-auto">
        <ul class="d-flex align-items-center">
            <li class="nav-item d-block d-lg-none">
                <a class="nav-link nav-icon search-bar-toggle" href="#"><i class="bi bi-search"></i></a>
            </li>
            <li class="nav-item">
                @if ($locale === 'ar')
                    <a class="nav-link lang-switch" href="{{ route('lang.switch', 'en') }}" title="English">EN</a>
                @else
                    <a class="nav-link lang-switch" href="{{ route('lang.switch', 'ar') }}" title="العربية">ع</a>
                @endif
            </li>
            <li class="nav-item dropdown pe-3">
                <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
                    <span class="avatar"><i class="bi bi-heart-pulse"></i></span>
                    <span class="d-none d-md-block dropdown-toggle ps-2">{{ __('visits.rx_doctor', ['name' => $me->name]) }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile">
                    <li class="dropdown-header">
                        <h6>{{ __('visits.rx_doctor', ['name' => $me->name]) }}</h6>
                        <span>{{ $me->specialty ?: __('admin.role_doctor') }}@if ($me->branch) &middot; {{ $me->branch->name }}@endif</span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('doctor.logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item d-flex align-items-center"><i class="bi bi-box-arrow-right"></i><span>{{ __('admin.logout') }}</span></button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</header>

<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-heading">{{ __('visits.panel') }}</li>
        @foreach ($menu as $item)
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs(...explode('|', $item['active'])) ? '' : 'collapsed' }}" href="{{ route($item['route']) }}">
                    <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</aside>

<main id="main" class="main">
    <div class="pagetitle d-flex flex-wrap align-items-end justify-content-between gap-2">
        <div>
            <h1>@yield('title', __('visits.panel'))</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('doctor.home') }}">{{ __('visits.home') }}</a></li>
                    @yield('breadcrumb')
                </ol>
            </nav>
        </div>
        <div class="pagetitle-actions mb-3">@yield('actions')</div>
    </div>

    <section class="section">
        @include('admin.partials.flash')
        @yield('content')
    </section>
</main>

@include('admin.partials.footer')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/admin/js/admin.js') }}?v={{ filemtime(public_path('assets/admin/js/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
