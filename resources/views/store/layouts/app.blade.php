@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $s = $storeSettings;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif{{ $s['name'] }}</title>
    <meta name="description" content="@yield('description', __('store.meta_description', ['name' => $s['name']]))">
    <meta name="theme-color" content="#4154f1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @if ($isRtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/store/css/store.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>

{{-- ===== Top bar ===== --}}
<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-3 small">
            @if ($s['hotline'])
                <a href="tel:{{ $s['hotline'] }}"><i class="bi bi-telephone"></i> <bdi>{{ $s['hotline'] }}</bdi></a>
            @endif
            @if ($s['whatsapp'])
                <a href="https://wa.me/{{ str_starts_with($s['whatsapp'], '0') ? '2'.$s['whatsapp'] : ltrim($s['whatsapp'], '+') }}" target="_blank" rel="noopener" class="d-none d-sm-inline"><i class="bi bi-whatsapp"></i> {{ __('store.whatsapp_us') }}</a>
            @endif
        </div>
        @if ($s['free_over'] > 0)
            <div class="small d-none d-md-block"><i class="bi bi-truck"></i> {{ __('store.free_delivery_over', ['amount' => number_format($s['free_over'])]) }}</div>
        @endif
        <a class="lang-link small" href="{{ route('lang.switch', $isRtl ? 'en' : 'ar') }}">{{ $isRtl ? 'English' : 'العربية' }}</a>
    </div>
</div>

{{-- ===== Header ===== --}}
<header class="store-header">
    <div class="container d-flex align-items-center gap-3 py-3">
        <button class="btn btn-link p-0 d-lg-none text-navy fs-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-label="{{ __('store.menu') }}"><i class="bi bi-list"></i></button>

        <a href="{{ route('store.home') }}" class="store-logo d-flex align-items-center gap-2">
            @if ($s['logo'])
                <img src="{{ $s['logo'] }}" alt="{{ $s['name'] }}">
            @else
                <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
                <span class="logo-text">{{ $s['name'] }}</span>
            @endif
        </a>

        <form action="{{ route('store.shop') }}" method="GET" class="store-search flex-grow-1 d-none d-md-block" role="search" autocomplete="off">
            <div class="position-relative">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('store.search_placeholder') }}"
                       data-suggest="{{ route('store.search.suggest') }}" aria-label="{{ __('store.search') }}">
                <button class="btn" type="submit" aria-label="{{ __('store.search') }}"><i class="bi bi-search"></i></button>
                <div class="suggest-box d-none"></div>
            </div>
        </form>

        <div class="d-flex align-items-center gap-1 ms-auto">
            <a href="{{ route('store.prescriptions.upload') }}" class="header-icon d-none d-xl-inline-flex" title="{{ __('account.upload_rx') }}">
                <i class="bi bi-file-earmark-medical"></i><span class="ms-1 small fw-semibold">{{ __('account.upload_rx') }}</span>
            </a>
            @auth
                @if (auth()->user()->isStaff())
                    <a href="{{ route('admin.dashboard') }}" class="header-icon" title="{{ __('admin.dashboard') }}"><i class="bi bi-speedometer2"></i></a>
                @else
                    {{-- جرس الإشعارات --}}
                    <div class="dropdown">
                        <a href="#" class="header-icon position-relative" data-bs-toggle="dropdown" aria-label="{{ __('notify.my_notifications') }}">
                            <i class="bi bi-bell"></i>
                            @if ($customerAlerts['unread'])<span class="cart-badge">{{ $customerAlerts['unread'] }}</span>@endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0 notif-menu">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                <strong class="text-navy">{{ __('notify.my_notifications') }}</strong>
                                @if ($customerAlerts['unread'])
                                    <form method="POST" action="{{ route('store.account.notifications.read') }}">@csrf
                                        <button class="btn btn-link btn-sm p-0">{{ __('notify.mark_all_read') }}</button>
                                    </form>
                                @endif
                            </div>
                            @forelse ($customerAlerts['latest'] as $n)
                                <a href="{{ route('store.account.notifications.open', $n->id) }}" class="notif-row compact {{ $n->read ? '' : 'unread' }}">
                                    <span class="notif-icon text-{{ $n->color }} bg-{{ $n->color }}-subtle"><i class="bi {{ $n->icon }}"></i></span>
                                    <span class="flex-grow-1 min-w-0">
                                        <span class="d-block fw-semibold small text-navy">{{ $n->title }}</span>
                                        <span class="d-block small text-muted text-truncate">{{ $n->body }}</span>
                                        <span class="d-block text-muted" style="font-size: 11px">{{ $n->time }}</span>
                                    </span>
                                </a>
                            @empty
                                <div class="p-4 text-center small text-muted"><i class="bi bi-bell-slash d-block fs-3 mb-1"></i>{{ __('notify.none') }}</div>
                            @endforelse
                            <a href="{{ route('store.account.notifications') }}" class="d-block text-center small fw-bold py-2 border-top">{{ __('notify.see_all') }}</a>
                        </div>
                    </div>

                    <div class="dropdown">
                        <a href="#" class="header-icon" data-bs-toggle="dropdown" aria-label="{{ __('account.my_account') }}">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-lg-inline ms-1 small fw-semibold">{{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><a class="dropdown-item" href="{{ route('store.account') }}"><i class="bi bi-bag-check me-2"></i>{{ __('account.my_orders') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('store.account.prescriptions') }}"><i class="bi bi-file-earmark-medical me-2"></i>{{ __('account.my_prescriptions') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('store.account.profile') }}"><i class="bi bi-person me-2"></i>{{ __('account.profile') }}</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('store.logout') }}">@csrf
                                    <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('admin.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endif
            @else
                <a href="{{ route('store.login') }}" class="header-icon" aria-label="{{ __('account.login_btn') }}">
                    <i class="bi bi-person"></i><span class="d-none d-lg-inline ms-1 small fw-semibold">{{ __('account.login_btn') }}</span>
                </a>
            @endauth
            <a href="{{ route('store.cart') }}" class="header-icon position-relative" aria-label="{{ __('store.cart') }}">
                <i class="bi bi-bag"></i>
                <span class="cart-badge {{ $cartCount ? '' : 'd-none' }}" data-cart-count>{{ $cartCount }}</span>
                <span class="d-none d-lg-inline ms-1 small fw-semibold">{{ __('store.cart') }}</span>
            </a>
        </div>
    </div>

    {{-- Mobile search --}}
    <div class="container d-md-none pb-3">
        <form action="{{ route('store.shop') }}" method="GET" class="store-search" role="search" autocomplete="off">
            <div class="position-relative">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('store.search_placeholder') }}" data-suggest="{{ route('store.search.suggest') }}">
                <button class="btn" type="submit"><i class="bi bi-search"></i></button>
                <div class="suggest-box d-none"></div>
            </div>
        </form>
    </div>

    {{-- Categories nav --}}
    <nav class="cat-nav d-none d-lg-block">
        <div class="container">
            <ul class="nav">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('store.shop') && ! request()->hasAny(['q', 'offers']) ? 'active' : '' }}" href="{{ route('store.shop') }}"><i class="bi bi-grid"></i> {{ __('store.all_products') }}</a></li>
                @foreach ($navCategories as $cat)
                    <li class="nav-item {{ $cat->children->isNotEmpty() ? 'dropdown' : '' }}">
                        <a class="nav-link {{ request()->is('category/'.$cat->slug) ? 'active' : '' }}" href="{{ route('store.category', $cat->slug) }}">
                            @if ($cat->icon)<i class="bi {{ $cat->icon }}"></i>@endif {{ $cat->name }}
                        </a>
                        @if ($cat->children->isNotEmpty())
                            <ul class="cat-dropdown">
                                @foreach ($cat->children as $child)
                                    <li><a href="{{ route('store.category', $child->slug) }}">{{ $child->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
                <li class="nav-item ms-auto"><a class="nav-link text-danger fw-bold" href="{{ route('store.shop', ['offers' => 1]) }}"><i class="bi bi-tag-fill"></i> {{ __('store.offers') }}</a></li>
            </ul>
        </div>
    </nav>
</header>

{{-- Mobile menu --}}
<div class="offcanvas {{ $isRtl ? 'offcanvas-end' : 'offcanvas-start' }}" tabindex="-1" id="mobileMenu">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold text-navy">{{ __('store.categories') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="list-group list-group-flush">
            <a href="{{ route('store.shop', ['offers' => 1]) }}" class="list-group-item list-group-item-action text-danger fw-bold"><i class="bi bi-tag-fill me-2"></i>{{ __('store.offers') }}</a>
            @foreach ($navCategories as $cat)
                <a href="{{ route('store.category', $cat->slug) }}" class="list-group-item list-group-item-action fw-semibold"><i class="bi {{ $cat->icon ?: 'bi-folder' }} me-2 text-primary"></i>{{ $cat->name }}</a>
                @foreach ($cat->children as $child)
                    <a href="{{ route('store.category', $child->slug) }}" class="list-group-item list-group-item-action ps-5 small">{{ $child->name }}</a>
                @endforeach
            @endforeach
        </div>
    </div>
</div>

<main class="store-main">
    @if (session('success') || session('error'))
        <div class="container mt-3">
            <div class="alert alert-{{ session('error') ? 'danger' : 'success' }} alert-dismissible fade show">
                {{ session('error') ?? session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @yield('content')
</main>

{{-- ===== Footer ===== --}}
<footer class="store-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="store-logo d-flex align-items-center gap-2 mb-3">
                    <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
                    <span class="logo-text text-white">{{ $s['name'] }}</span>
                </div>
                <p class="small opacity-75">{{ __('store.footer_about') }}</p>
                <div class="d-flex gap-2">
                    @foreach (['facebook', 'instagram', 'tiktok'] as $net)
                        @if ($s[$net])
                            <a href="{{ $s[$net] }}" target="_blank" rel="noopener" class="social" aria-label="{{ $net }}"><i class="bi bi-{{ $net }}"></i></a>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>{{ __('store.categories') }}</h6>
                <ul class="list-unstyled small">
                    @foreach ($navCategories->take(6) as $cat)
                        <li><a href="{{ route('store.category', $cat->slug) }}">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>{{ __('store.our_branches') }}</h6>
                <ul class="list-unstyled small">
                    @foreach ($footerBranches as $b)
                        <li class="mb-1"><i class="bi bi-geo-alt"></i> {{ $b->name }} <span class="opacity-75">— {{ $b->working_hours }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>{{ __('store.contact_us') }}</h6>
                <ul class="list-unstyled small">
                    @if ($s['hotline'])<li><i class="bi bi-telephone"></i> <bdi>{{ $s['hotline'] }}</bdi></li>@endif
                    @if ($s['whatsapp'])<li><i class="bi bi-whatsapp"></i> <bdi>{{ $s['whatsapp'] }}</bdi></li>@endif
                    @if ($s['email'])<li><i class="bi bi-envelope"></i> <bdi>{{ $s['email'] }}</bdi></li>@endif
                </ul>
                <div class="small opacity-75 mt-2"><i class="bi bi-shield-check"></i> {{ __('store.licensed') }}</div>
            </div>
        </div>
        <hr class="opacity-25">
        <div class="small opacity-75 text-center">&copy; {{ date('Y') }} {{ $s['name'] }}. {{ __('admin.rights') }}</div>
    </div>
</footer>

{{-- Toasts --}}
<div class="toast-container position-fixed bottom-0 {{ $isRtl ? 'start-0' : 'end-0' }} p-3" id="toasts"></div>

@php
    $storeJs = [
        'cartAdd' => route('store.cart.add'),
        'cartUrl' => route('store.cart'),
        'i18n' => [
            'view_cart' => __('store.view_cart'),
            'no_results' => __('store.no_results'),
            'see_all' => __('store.see_all_results'),
            'out' => __('store.out_of_stock_short'),
            'currency' => __('admin.currency'),
        ],
    ];
@endphp
<script>window.Store = @json($storeJs);</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/store/js/store.js') }}"></script>
@stack('scripts')
</body>
</html>
