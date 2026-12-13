@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $s = $storeSettings;
    $user = auth()->user();
    $isCustomer = $user && ! $user->isStaff();
    $waLink = $s['whatsapp'] ? 'https://wa.me/'.(str_starts_with($s['whatsapp'], '0') ? '2'.$s['whatsapp'] : ltrim($s['whatsapp'], '+')) : null;
    $arrow = $isRtl ? 'left' : 'right';
    $tones = ['tone-0', 'tone-1', 'tone-2', 'tone-3', 'tone-4', 'tone-5'];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>document.documentElement.classList.add('js')</script>
    @php
        // ===== SEO =====
        // @section('x', $value) بيعمل escape للقيمة، وإحنا بنعمل escape تاني تحت، فبنرجّعها نص عادي الأول
        $plain = fn (string $section) => html_entity_decode(trim($__env->yieldContent($section)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $seoTitle = $plain('title');
        $seoTitle = $seoTitle !== '' ? $seoTitle.' | '.$s['name'] : ($s['name'].' | '.__('store.home_title_suffix'));
        $seoDesc = \App\Support\Seo::describe($plain('description') ?: ($s['seo_description'] ?: __('store.meta_description', ['name' => $s['name']])));
        $seoCanonical = \App\Support\Seo::canonical();
        $seoImage = $plain('og_image') ?: asset('images/og-default.png');
        $seoRobots = $__env->yieldContent('robots') ?: \App\Support\Seo::robots();
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="robots" content="{{ $seoRobots }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    @if (str_starts_with($seoRobots, 'index'))
        @foreach (\App\Support\Seo::alternates() as $hl => $href)
            <link rel="alternate" hreflang="{{ $hl }}" href="{{ $href }}">
        @endforeach
    @endif
    @if ($s['google_verification'])<meta name="google-site-verification" content="{{ $s['google_verification'] }}">@endif
    <meta name="theme-color" content="#2b3990">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    {{-- Open Graph / Twitter (شكل اللينك لما يتشارك على واتساب وفيسبوك) --}}
    <meta property="og:site_name" content="{{ $s['name'] }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:locale" content="{{ $isRtl ? 'ar_EG' : 'en_US' }}">
    <meta property="og:locale:alternate" content="{{ $isRtl ? 'en_US' : 'ar_EG' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @stack('meta')

    {{-- بيانات منظّمة: الموقع والصيدلية (كل الصفحات) + اللي كل صفحة بتضيفه --}}
    @include('store.partials.jsonld-site')
    @stack('jsonld')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $fontUrl = 'https://fonts.googleapis.com/css2?family='.($isRtl ? 'Cairo' : 'Nunito').':wght@400;600;700;800&display=swap';
    @endphp
    {{-- خط اللغة الحالية بس، ومن غير ما يوقّف رسم الصفحة --}}
    <link rel="preload" as="style" href="{{ $fontUrl }}">
    <link href="{{ $fontUrl }}" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="{{ $fontUrl }}" rel="stylesheet"></noscript>
    @if ($isRtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"></noscript>
    <link href="{{ asset('assets/store/css/store.css') }}?v={{ filemtime(public_path('assets/store/css/store.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<a href="#main" class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-white z-3">{{ __('store.home') }}</a>

{{-- ===== Announcement bar ===== --}}
<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center gap-3">
        <div class="d-none d-md-flex align-items-center gap-3">
            @if ($s['hotline'])
                <a href="tel:{{ $s['hotline'] }}"><i class="bi bi-telephone"></i> <bdi>{{ $s['hotline'] }}</bdi></a>
            @endif
            @if ($waLink)
                <a href="{{ $waLink }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> {{ __('store.whatsapp_us') }}</a>
            @endif
        </div>
        <div class="announce" data-announce>
            @if ($s['free_over'] > 0)
                <span class="on"><i class="bi bi-truck"></i>{{ __('store.free_delivery_over', ['amount' => number_format($s['free_over'])]) }}</span>
            @endif
            <span class="{{ $s['free_over'] > 0 ? '' : 'on' }}"><i class="bi bi-file-earmark-medical"></i>{{ __('store.announce_rx') }}</span>
            <span><i class="bi bi-patch-check"></i>{{ __('store.announce_original') }}</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('store.track') }}" class="d-none d-md-inline"><i class="bi bi-truck"></i> {{ __('store.track_order') }}</a>
            <a class="lang-link" href="{{ \App\Support\Seo::switchUrl($isRtl ? 'en' : 'ar') }}" hreflang="{{ $isRtl ? 'en' : 'ar' }}" lang="{{ $isRtl ? 'en' : 'ar' }}">{{ $isRtl ? 'English' : 'العربية' }}</a>
        </div>
    </div>
</div>

{{-- ===== Header ===== --}}
<header class="store-header" id="storeHeader">
    <div class="container d-flex align-items-center gap-2 gap-lg-4 py-2 py-lg-3">
        <button class="btn btn-link p-0 d-lg-none text-navy fs-2 lh-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-label="{{ __('store.menu') }}"><i class="bi bi-list"></i></button>

        <a href="{{ route('store.home') }}" class="store-logo d-flex align-items-center gap-2" aria-label="{{ $s['name'] }}">
            @if ($s['logo'])
                <img src="{{ $s['logo'] }}" alt="{{ $s['name'] }}" fetchpriority="high">
            @else
                <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
                <span class="logo-text">{{ $s['name'] }}<span class="logo-sub d-none d-sm-block">{{ __('store.slide_main_tag') }}</span></span>
            @endif
        </a>

        <form action="{{ route('store.shop') }}" method="GET" class="store-search flex-grow-1 d-none d-md-block mx-auto" role="search" autocomplete="off">
            <div class="position-relative">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('store.search_placeholder') }}"
                       data-suggest="{{ route('store.search.suggest') }}" aria-label="{{ __('store.search') }}">
                <button class="btn" type="submit" aria-label="{{ __('store.search') }}"><i class="bi bi-search"></i></button>
                <div class="suggest-box d-none"></div>
            </div>
        </form>

        <div class="header-actions d-flex align-items-center ms-auto ms-md-0">
            <a href="{{ route('store.prescriptions.upload') }}" class="header-rx d-none d-xl-inline-flex">
                <i class="bi bi-file-earmark-medical"></i> {{ __('account.upload_rx') }}
            </a>
            @auth
                @if ($user->isStaff())
                    <a href="{{ route('admin.dashboard') }}" class="header-icon" title="{{ __('admin.dashboard') }}"><i class="bi bi-speedometer2"></i><span class="hi-label d-none d-lg-block">{{ __('admin.dashboard') }}</span></a>
                @else
                    <a href="{{ route('store.account.wishlist') }}" class="header-icon d-none d-sm-inline-flex" aria-label="{{ __('store.wishlist') }}">
                        <i class="bi bi-heart"></i><span class="hi-label d-none d-lg-block">{{ __('store.wishlist') }}</span>
                        <span class="cart-badge {{ $wishlistCount ? '' : 'd-none' }}" data-wishlist-count>{{ $wishlistCount }}</span>
                    </a>
                    {{-- جرس الإشعارات --}}
                    <div class="dropdown">
                        <a href="#" class="header-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('notify.my_notifications') }}">
                            <i class="bi bi-bell"></i><span class="hi-label d-none d-lg-block">{{ __('account.notifications') }}</span>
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

                    <div class="dropdown d-none d-lg-block">
                        <a href="#" class="header-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('account.my_account') }}">
                            <i class="bi bi-person-circle"></i>
                            <span class="hi-label">{{ \Illuminate\Support\Str::words($user->name, 1, '') }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><a class="dropdown-item" href="{{ route('store.account') }}"><i class="bi bi-bag-check me-2"></i>{{ __('account.my_orders') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('store.account.prescriptions') }}"><i class="bi bi-file-earmark-medical me-2"></i>{{ __('account.my_prescriptions') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('store.account.wishlist') }}"><i class="bi bi-heart me-2"></i>{{ __('store.wishlist') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('store.account.consultations') }}"><i class="bi bi-chat-heart me-2"></i>{{ __('consultations.my_consultations') }}</a></li>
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
                    <i class="bi bi-person"></i><span class="hi-label d-none d-lg-block">{{ __('account.login_btn') }}</span>
                </a>
            @endauth
            <a href="{{ route('store.cart') }}" class="header-icon" aria-label="{{ __('store.cart') }}">
                <i class="bi bi-bag"></i><span class="hi-label d-none d-lg-block">{{ __('store.cart') }}</span>
                <span class="cart-badge {{ $cartCount ? '' : 'd-none' }}" data-cart-count>{{ $cartCount }}</span>
            </a>
        </div>
    </div>

    {{-- Mobile search --}}
    <div class="container d-md-none pb-2">
        <form action="{{ route('store.shop') }}" method="GET" class="store-search" role="search" autocomplete="off">
            <div class="position-relative">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('store.search_placeholder') }}" data-suggest="{{ route('store.search.suggest') }}" aria-label="{{ __('store.search') }}">
                <button class="btn" type="submit" aria-label="{{ __('store.search') }}"><i class="bi bi-search"></i></button>
                <div class="suggest-box d-none"></div>
            </div>
        </form>
    </div>

    {{-- Categories nav + mega menu --}}
    <nav class="cat-nav d-none d-lg-block" aria-label="{{ __('store.categories') }}">
        <div class="container">
            <ul class="nav">
                <li class="nav-item mega-wrap">
                    <a class="nav-link mega-toggle" href="{{ route('store.shop') }}"><i class="bi bi-grid-3x3-gap-fill"></i> {{ __('store.browse_categories') }} <i class="bi bi-chevron-down small"></i></a>
                    <div class="mega">
                        @foreach ($navCategories as $cat)
                            <div class="mega-col {{ $tones[$loop->index % 6] }}">
                                <h6><span class="mi" style="background: var(--cs); color: var(--c)"><i class="bi {{ $cat->icon ?: 'bi-grid' }}"></i></span><a href="{{ route('store.category', $cat->slug) }}">{{ $cat->name }}</a></h6>
                                @if ($cat->children->isNotEmpty())
                                    <ul>
                                        @foreach ($cat->children as $child)
                                            <li><a href="{{ route('store.category', $child->slug) }}">{{ $child->name }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('store.home') ? 'active' : '' }}" href="{{ route('store.home') }}">{{ __('store.home') }}</a></li>
                @foreach ($navCategories->take(2) as $cat)
                    <li class="nav-item"><a class="nav-link {{ request()->is('category/'.$cat->slug) ? 'active' : '' }}" href="{{ route('store.category', $cat->slug) }}">{{ $cat->name }}</a></li>
                @endforeach
                <li class="nav-item"><a class="nav-link text-danger {{ request()->routeIs('store.offers') ? 'active' : '' }}" href="{{ route('store.offers') }}"><i class="bi bi-tag-fill text-danger"></i> {{ __('store.offers') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('store.guide*') ? 'active' : '' }}" href="{{ route('store.guide') }}"><i class="bi bi-signpost-split"></i> {{ __('guide.nav') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('store.consultations') ? 'active' : '' }}" href="{{ route('store.consultations') }}"><i class="bi bi-chat-heart"></i> {{ __('consultations.nav') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('store.blog*') ? 'active' : '' }}" href="{{ route('store.blog') }}"><i class="bi bi-journal-medical"></i> {{ __('blog.blog') }}</a></li>
                @if ($s['hotline'])
                    <li class="nav-item ms-auto d-none d-xl-block">
                        <a class="nav-hotline" href="tel:{{ $s['hotline'] }}"><i class="bi bi-headset"></i><span><small>{{ __('store.consult_pharmacist') }}</small><bdi>{{ $s['hotline'] }}</bdi></span></a>
                    </li>
                @endif
            </ul>
        </div>
    </nav>
</header>

{{-- ===== Mobile menu ===== --}}
<div class="offcanvas {{ $isRtl ? 'offcanvas-end' : 'offcanvas-start' }} mobile-menu" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuTitle">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0" id="mobileMenuTitle">{{ $s['name'] }}</h5>
            @if ($isCustomer)<small class="opacity-75">{{ $user->name }}</small>@endif
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="p-3 d-flex gap-2">
            <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-accent flex-fill"><i class="bi bi-file-earmark-medical"></i> {{ __('account.upload_rx') }}</a>
            @guest<a href="{{ route('store.login') }}" class="btn btn-soft flex-fill"><i class="bi bi-person"></i> {{ __('account.login_btn') }}</a>@endguest
        </div>
        <div class="list-group list-group-flush">
            <a href="{{ route('store.offers') }}" class="list-group-item list-group-item-action text-danger fw-bold"><i class="bi bi-tag-fill text-danger"></i> {{ __('store.offers') }}</a>
            <a href="{{ route('store.guide') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-signpost-split"></i> {{ __('guide.nav') }}</a>
            <a href="{{ route('store.consultations') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-chat-heart"></i> {{ __('consultations.nav') }}</a>
            <a href="{{ route('store.tools') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-calculator"></i> {{ __('tools.nav') }}</a>
            <a href="{{ route('store.track') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-truck"></i> {{ __('store.track_order') }}</a>
            <a href="{{ route('store.branches') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-geo-alt"></i> {{ __('store_branches.nav') }}</a>
            <a href="{{ route('store.compare') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-layout-three-columns"></i> {{ __('compare.title') }}</a>
            <a href="{{ route('store.blog') }}" class="list-group-item list-group-item-action fw-bold"><i class="bi bi-journal-medical"></i> {{ __('blog.blog') }}</a>
        </div>
        <div class="mm-title">{{ __('store.categories') }}</div>
        <div class="accordion accordion-flush" id="mmCats">
            @foreach ($navCategories as $cat)
                @if ($cat->children->isNotEmpty())
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed py-2 fw-semibold text-navy" type="button" data-bs-toggle="collapse" data-bs-target="#mm-{{ $cat->id }}">
                                <i class="bi {{ $cat->icon ?: 'bi-folder' }} me-2 text-primary"></i>{{ $cat->name }}
                            </button>
                        </h2>
                        <div id="mm-{{ $cat->id }}" class="accordion-collapse collapse" data-bs-parent="#mmCats">
                            <div class="list-group list-group-flush small">
                                <a href="{{ route('store.category', $cat->slug) }}" class="list-group-item list-group-item-action ps-5 fw-bold">{{ __('store.view_all') }}</a>
                                @foreach ($cat->children as $child)
                                    <a href="{{ route('store.category', $child->slug) }}" class="list-group-item list-group-item-action ps-5">{{ $child->name }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('store.category', $cat->slug) }}" class="list-group-item list-group-item-action fw-semibold py-2 px-3 d-block text-navy border-bottom"><i class="bi {{ $cat->icon ?: 'bi-folder' }} me-2 text-primary"></i>{{ $cat->name }}</a>
                @endif
            @endforeach
        </div>
        @if ($isCustomer)
            <div class="mm-title">{{ __('account.my_account') }}</div>
            <div class="list-group list-group-flush">
                <a href="{{ route('store.account') }}" class="list-group-item list-group-item-action"><i class="bi bi-bag-check"></i> {{ __('account.my_orders') }}</a>
                <a href="{{ route('store.account.prescriptions') }}" class="list-group-item list-group-item-action"><i class="bi bi-file-earmark-medical"></i> {{ __('account.my_prescriptions') }}</a>
                <a href="{{ route('store.account.wishlist') }}" class="list-group-item list-group-item-action"><i class="bi bi-heart"></i> {{ __('store.wishlist') }}</a>
                <a href="{{ route('store.account.consultations') }}" class="list-group-item list-group-item-action"><i class="bi bi-chat-heart"></i> {{ __('consultations.my_consultations') }}</a>
                <a href="{{ route('store.account.profile') }}" class="list-group-item list-group-item-action"><i class="bi bi-person"></i> {{ __('account.profile') }}</a>
            </div>
        @endif
        <div class="mm-title">{{ __('store.col_help') }}</div>
        <div class="list-group list-group-flush">
            @foreach (['faq' => 'bi-question-circle', 'delivery-returns' => 'bi-truck', 'contact' => 'bi-headset', 'about' => 'bi-info-circle'] as $page => $icon)
                <a href="{{ route('store.page', $page) }}" class="list-group-item list-group-item-action"><i class="bi {{ $icon }}"></i> {{ __('pages.'.str_replace('-', '_', $page)) }}</a>
            @endforeach
            <a href="{{ \App\Support\Seo::switchUrl($isRtl ? 'en' : 'ar') }}" hreflang="{{ $isRtl ? 'en' : 'ar' }}" class="list-group-item list-group-item-action"><i class="bi bi-translate"></i> {{ $isRtl ? 'English' : 'العربية' }}</a>
            @if ($isCustomer)
                <form method="POST" action="{{ route('store.logout') }}">@csrf
                    <button class="list-group-item list-group-item-action text-danger"><i class="bi bi-box-arrow-right text-danger"></i> {{ __('admin.logout') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>

<main class="store-main" id="main">
    @if (session('success') || session('error'))
        <div class="container mt-3">
            <div class="alert alert-{{ session('error') ? 'danger' : 'success' }} alert-dismissible fade show shadow-sm">
                <i class="bi bi-{{ session('error') ? 'exclamation-circle' : 'check-circle' }} me-1"></i>
                {{ session('error') ?? session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @yield('content')
</main>

{{-- ===== Footer ===== --}}
<section class="footer-perks">
    <div class="container">
        <div class="trust-strip">
            @foreach ([['bi-patch-check', 'trust_original'], ['bi-truck', 'trust_delivery'], ['bi-person-badge', 'trust_pharmacist'], ['bi-cash-coin', 'trust_cod']] as [$icon, $key])
                <div class="trust-item"><i class="bi {{ $icon }}"></i><div><strong>{{ __('store.'.$key) }}</strong><span>{{ __('store.'.$key.'_text') }}</span></div></div>
            @endforeach
        </div>
    </div>
</section>
<footer class="store-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="store-logo d-flex align-items-center gap-2 mb-3">
                    <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
                    <span class="logo-text">{{ $s['name'] }}</span>
                </div>
                <p class="small opacity-75 mb-3">{{ __('store.footer_about') }}</p>
                <div class="licensed-badge mb-3"><i class="bi bi-shield-check"></i> {{ __('store.licensed') }}</div>
                <div class="d-flex gap-2">
                    @foreach (['facebook', 'instagram', 'tiktok'] as $net)
                        @if ($s[$net])
                            <a href="{{ $s[$net] }}" target="_blank" rel="noopener" class="social" aria-label="{{ ucfirst($net) }}"><i class="bi bi-{{ $net }}"></i></a>
                        @endif
                    @endforeach
                    @if ($waLink)<a href="{{ $waLink }}" target="_blank" rel="noopener" class="social" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <h6>{{ __('store.col_shop') }}</h6>
                <ul class="list-unstyled small">
                    @foreach ($navCategories->take(5) as $cat)
                        <li><a href="{{ route('store.category', $cat->slug) }}">{{ $cat->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('store.offers') }}">{{ __('store.offers') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <h6>{{ __('store.col_help') }}</h6>
                <ul class="list-unstyled small">
                    <li><a href="{{ route('store.consultations') }}">{{ __('consultations.nav') }}</a></li>
                    <li><a href="{{ route('store.blog') }}">{{ __('blog.blog') }}</a></li>
                    <li><a href="{{ route('store.guide') }}">{{ __('guide.nav') }}</a></li>
                    <li><a href="{{ route('store.tools') }}">{{ __('tools.nav') }}</a></li>
                    <li><a href="{{ route('store.branches') }}">{{ __('store_branches.nav') }}</a></li>
                    <li><a href="{{ route('store.track') }}">{{ __('store.track_order') }}</a></li>
                    @foreach (\App\Http\Controllers\Store\PageController::PAGES as $page)
                        <li><a href="{{ route('store.page', $page) }}">{{ __('pages.'.str_replace('-', '_', $page)) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <h6>{{ __('store.col_account') }}</h6>
                <ul class="list-unstyled small">
                    <li><a href="{{ route('store.account') }}">{{ __('account.my_orders') }}</a></li>
                    <li><a href="{{ route('store.account.prescriptions') }}">{{ __('account.my_prescriptions') }}</a></li>
                    <li><a href="{{ route('store.account.wishlist') }}">{{ __('store.wishlist') }}</a></li>
                    <li><a href="{{ route('store.prescriptions.upload') }}">{{ __('account.upload_rx') }}</a></li>
                    <li><a href="{{ route('store.cart') }}">{{ __('store.cart') }}</a></li>
                    <li><a href="{{ route('store.compare') }}">{{ __('compare.title') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-12 col-lg-2">
                <h6>{{ __('store.contact_us') }}</h6>
                @if ($s['hotline'])
                    <a href="tel:{{ $s['hotline'] }}" class="footer-contact"><i class="bi bi-telephone"></i><span><small>{{ __('pages.call_us') }}</small><bdi>{{ $s['hotline'] }}</bdi></span></a>
                @endif
                @if ($waLink)
                    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="footer-contact"><i class="bi bi-whatsapp"></i><span><small>{{ __('pages.whatsapp') }}</small><bdi>{{ $s['whatsapp'] }}</bdi></span></a>
                @endif
                @if ($s['email'])
                    <a href="mailto:{{ $s['email'] }}" class="footer-contact"><i class="bi bi-envelope"></i><span class="min-w-0"><small>{{ __('pages.email_us') }}</small><bdi class="d-block text-truncate">{{ $s['email'] }}</bdi></span></a>
                @endif
                <a href="{{ route('store.branches') }}" class="footer-contact"><i class="bi bi-geo-alt"></i><span><small>{{ __('store.our_branches') }}</small>{{ $footerBranches->count() }}</span></a>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="opacity-75">&copy; {{ date('Y') }} {{ $s['name'] }}. {{ __('admin.rights') }}</div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="opacity-75 small">{{ __('store.payment_methods') }}:</span>
                @foreach ($s['payments'] as $pay => $icon)
                    <span class="pay-chip"><i class="bi {{ $icon }}"></i> {{ __('store.pay_'.$pay) }}</span>
                @endforeach
            </div>
        </div>
    </div>
</footer>

{{-- ===== Mobile bottom nav ===== --}}
<nav class="bottom-nav d-lg-none" aria-label="{{ __('store.menu') }}">
    <a href="{{ route('store.home') }}" class="{{ request()->routeIs('store.home') ? 'active' : '' }}"><i class="bi bi-house{{ request()->routeIs('store.home') ? '-fill' : '' }}"></i>{{ __('store.home') }}</a>
    <a href="#" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" class="{{ request()->routeIs('store.shop', 'store.category', 'store.brand') ? 'active' : '' }}"><i class="bi bi-grid"></i>{{ __('store.categories') }}</a>
    <a href="{{ route('store.prescriptions.upload') }}" class="bn-rx {{ request()->routeIs('store.prescriptions.upload') ? 'active' : '' }}"><i class="bi bi-camera"></i>{{ __('account.upload_rx') }}</a>
    <a href="{{ route('store.cart') }}" class="{{ request()->routeIs('store.cart', 'store.checkout') ? 'active' : '' }}"><i class="bi bi-bag"></i>{{ __('store.cart') }}
        <span class="cart-badge {{ $cartCount ? '' : 'd-none' }}" data-cart-count>{{ $cartCount }}</span></a>
    <a href="{{ $isCustomer ? route('store.account') : route('store.login') }}" class="{{ request()->routeIs('store.account*', 'store.login', 'store.register') ? 'active' : '' }}"><i class="bi bi-person"></i>{{ $isCustomer ? __('account.my_account') : __('account.login_btn') }}</a>
</nav>

{{-- شريط المقارنة (بيظهر لما يبقى فيه منتجات في المقارنة) --}}
@unless (request()->routeIs('store.compare', 'store.checkout'))
    <div class="compare-bar {{ $compareItems ? '' : 'd-none' }}" data-compare-bar role="region" aria-label="{{ __('compare.title') }}">
        <div class="cb-slots" data-compare-slots>
            @for ($i = 0; $i < \App\Support\Compare::MAX; $i++)
                @php $it = $compareItems[$i] ?? null; @endphp
                <span class="cb-slot {{ $it ? 'full' : '' }}" @if ($it) title="{{ $it['name'] }}" @endif>
                    @if ($it)@if ($it['image'])<img src="{{ $it['image'] }}" alt="">@else<i class="bi {{ $it['icon'] }}"></i>@endif @endif
                </span>
            @endfor
        </div>
        <div class="cb-text">
            <strong>{{ __('compare.title') }}</strong>
            <small data-compare-count>{{ __('compare.count', ['n' => count($compareItems), 'max' => \App\Support\Compare::MAX]) }}</small>
        </div>
        <a href="{{ route('store.compare') }}" class="btn btn-primary btn-sm">{{ __('compare.go') }}</a>
        <button type="button" class="cb-clear" data-compare-clear="{{ route('store.compare.clear') }}" aria-label="{{ __('compare.clear') }}" title="{{ __('compare.clear') }}"><i class="bi bi-x-lg"></i></button>
    </div>
@endunless

{{-- Floating buttons --}}
<div class="float-btns">
    <button type="button" class="float-btn float-top" data-to-top aria-label="{{ __('store.back_to_top') }}"><i class="bi bi-arrow-up"></i></button>
    @if ($waLink)
        <a href="{{ $waLink }}" target="_blank" rel="noopener" class="float-btn float-wa" aria-label="{{ __('store.whatsapp_us') }}" title="{{ __('store.consult_pharmacist') }}"><i class="bi bi-whatsapp"></i></a>
    @endif
</div>

{{-- Toasts --}}
<div class="toast-container position-fixed bottom-0 {{ $isRtl ? 'start-0' : 'end-0' }} p-3" id="toasts"></div>

@php
    $storeJs = [
        'cartAdd' => route('store.cart.add'),
        'cartUrl' => route('store.cart'),
        'loginUrl' => route('store.login'),
        'i18n' => [
            'view_cart' => __('store.view_cart'),
            'no_results' => __('store.no_results'),
            'see_all' => __('store.see_all_results'),
            'out' => __('store.out_of_stock_short'),
            'currency' => __('admin.currency'),
            'login_to_save' => __('store.login_to_save'),
            'add_wishlist' => __('store.add_wishlist'),
            'remove_wishlist' => __('store.remove_wishlist'),
            'link_copied' => __('store.link_copied'),
            'offer_ended' => __('offers.ended'),
            'cd_days' => __('offers.cd_days'),
            'compare_count' => __('compare.count', ['n' => ':n', 'max' => \App\Support\Compare::MAX]),
            'compare_add' => __('compare.add'),
            'compare_remove' => __('compare.remove'),
        ],
    ];
@endphp
<script>window.Store = @json($storeJs);</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/store/js/store.js') }}?v={{ filemtime(public_path('assets/store/js/store.js')) }}"></script>
@stack('scripts')
</body>
</html>
