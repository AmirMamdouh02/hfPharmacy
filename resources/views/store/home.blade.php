@extends('store.layouts.app')

@php
    $isRtl = app()->getLocale() === 'ar';
    $arrow = $isRtl ? 'left' : 'right';
    $tones = ['tone-0', 'tone-1', 'tone-2', 'tone-3', 'tone-4', 'tone-5'];
    $maxOff = $offers->map->discountPercent()->max();
    // الصفحة بتترسم قبل الـ layout، فبنقرا الإعدادات اللي محتاجينها هنا مباشرة (متخزنة في الكاش)
    $s = ['hotline' => \App\Models\Setting::get('hotline'), 'whatsapp' => \App\Models\Setting::get('whatsapp')];
    $waLink = $s['whatsapp'] ? 'https://wa.me/'.(str_starts_with($s['whatsapp'], '0') ? '2'.$s['whatsapp'] : ltrim($s['whatsapp'], '+')) : null;
    $catBySlug = $categories->keyBy('slug');
    $tabs = collect([
        'best' => [__('store.best_sellers'), 'bi-fire', $bestSellers],
        'new' => [__('store.new_arrivals'), 'bi-stars', $newArrivals],
        'featured' => [__('store.featured'), 'bi-award', $featured],
    ])->filter(fn ($t) => $t[2]->isNotEmpty());
@endphp

@section('content')

{{-- ===== Hero: slider + side tiles ===== --}}
<section class="hero-wrap">
    <div class="container">
        <div class="row g-3">
            <div class="col-lg-8">
                <div id="heroSlider" class="carousel slide hero-slider" data-bs-ride="carousel" data-bs-interval="6000">
                    <div class="carousel-indicators">
                        @foreach (range(0, 2) as $i)
                            <button type="button" data-bs-target="#heroSlider" data-bs-slide-to="{{ $i }}" class="{{ $i ? '' : 'active' }}" @if (! $i) aria-current="true" @endif aria-label="{{ $i + 1 }}"></button>
                        @endforeach
                    </div>
                    <div class="carousel-inner h-100">
                        <div class="carousel-item active h-100">
                            <div class="hero-slide s1">
                                <i class="bi bi-capsule-pill deco"></i>
                                <div class="content">
                                    <span class="hero-tag"><i class="bi bi-shield-check"></i> {{ __('store.hero_tag') }}</span>
                                    <h1 class="hero-title">{!! __('store.hero_title') !!}</h1>
                                    <p class="hero-text">{{ __('store.hero_text') }}</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ route('store.shop') }}" class="btn btn-light btn-lg px-4"><i class="bi bi-bag"></i> {{ __('store.shop_now') }}</a>
                                        <a href="{{ route('store.shop', ['offers' => 1, 'sort' => 'discount']) }}" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-tag"></i> {{ __('store.see_offers') }}</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="carousel-item h-100">
                            <div class="hero-slide s2">
                                <i class="bi bi-file-earmark-medical deco"></i>
                                <div class="content">
                                    <span class="hero-tag"><i class="bi bi-person-badge"></i> {{ __('store.slide_rx_tag') }}</span>
                                    <h2 class="hero-title">{!! __('store.slide_rx_title') !!}</h2>
                                    <p class="hero-text">{{ __('store.slide_rx_text') }}</p>
                                    <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-light btn-lg px-4"><i class="bi bi-camera"></i> {{ __('account.upload_rx') }}</a>
                                </div>
                            </div>
                        </div>
                        <div class="carousel-item h-100">
                            <div class="hero-slide s3">
                                <i class="bi bi-percent deco"></i>
                                <div class="content">
                                    <span class="hero-tag"><i class="bi bi-lightning-charge-fill"></i> {{ $maxOff ? __('store.up_to_off', ['percent' => $maxOff]) : __('store.slide_offers_tag') }}</span>
                                    <h2 class="hero-title">{!! __('store.slide_offers_title') !!}</h2>
                                    <p class="hero-text">{{ __('store.slide_offers_text') }}</p>
                                    <a href="{{ route('store.shop', ['offers' => 1, 'sort' => 'discount']) }}" class="btn btn-light btn-lg px-4"><i class="bi bi-tag"></i> {{ __('store.see_offers') }}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 d-none d-lg-block">
                <div class="hero-side">
                    @foreach ([['devices', 't1', 'bi-activity', 'side_devices'], ['mother-baby', 't2', 'bi-balloon-heart', 'side_baby']] as [$slug, $tone, $icon, $key])
                        @php $cat = $catBySlug->get($slug) ?? $categories->get($loop->index); @endphp
                        @if ($cat)
                            <a href="{{ route('store.category', $cat->slug) }}" class="side-tile {{ $tone }}">
                                <h5>{{ $catBySlug->has($slug) ? __('store.'.$key) : $cat->name }}</h5>
                                <p>{{ $catBySlug->has($slug) ? __('store.'.$key.'_text') : __('store.products_count', ['count' => $cat->products_count]) }}</p>
                                <span class="go">{{ __('store.shop_now_short') }} <i class="bi bi-arrow-{{ $arrow }}"></i></span>
                                <i class="bi {{ $catBySlug->has($slug) ? $icon : ($cat->icon ?: 'bi-grid') }}"></i>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        <div class="trust-strip">
            @foreach ([['bi-patch-check', 'trust_original'], ['bi-truck', 'trust_delivery'], ['bi-person-badge', 'trust_pharmacist'], ['bi-cash-coin', 'trust_cod']] as [$icon, $key])
                <div class="trust-item"><i class="bi {{ $icon }}"></i><div><strong>{{ __('store.'.$key) }}</strong><span>{{ __('store.'.$key.'_text') }}</span></div></div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Categories ===== --}}
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><span class="hicon"><i class="bi bi-grid-fill"></i></span>{{ __('store.shop_by_category') }}</h2>
            </div>
            <a href="{{ route('store.shop') }}" class="head-link">{{ __('store.view_all') }} <i class="bi bi-arrow-{{ $arrow }}"></i></a>
        </div>
        <div class="cat-grid">
            @foreach ($categories as $cat)
                <a href="{{ route('store.category', $cat->slug) }}" class="cat-tile {{ $tones[$loop->index % 6] }}">
                    <span class="cat-icon"><i class="bi {{ $cat->icon ?: 'bi-grid' }}"></i></span>
                    <span class="cat-name">{{ $cat->name }}</span>
                    <span class="cat-count">{{ __('store.products_count', ['count' => $cat->products_count]) }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Deals ===== --}}
@if ($offers->isNotEmpty())
<section class="section pt-0">
    <div class="container">
        <div class="deals-band">
            <div class="section-head">
                <div>
                    <h2><span class="hicon"><i class="bi bi-lightning-charge-fill"></i></span>{{ __('store.best_offers') }}</h2>
                    <p>{{ __('store.deals_text') }}</p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('store.shop', ['offers' => 1, 'sort' => 'discount']) }}" class="head-link d-none d-sm-inline-flex">{{ __('store.view_all') }} <i class="bi bi-arrow-{{ $arrow }}"></i></a>
                    <div class="scroller-nav" data-scroller-nav="deals">
                        <button type="button" aria-label="{{ __('store.prev') }}"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" aria-label="{{ __('store.next') }}"><i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
            </div>
            <div class="scroller" data-scroller="deals">
                <div class="scroller-track">
                    @foreach ($offers as $product)
                        <div>@include('store.partials.product-card')</div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ===== Shop by need ===== --}}
@if ($needs->isNotEmpty())
<section class="section-sm">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><span class="hicon"><i class="bi bi-heart-pulse"></i></span>{{ __('store.shop_by_need') }}</h2>
                <p>{{ __('store.shop_by_need_text') }}</p>
            </div>
        </div>
        <div class="need-row">
            @foreach ($needs as $need)
                <a href="{{ route('store.category', $need->slug) }}" class="need-chip {{ $tones[$loop->index % 6] }}">
                    <i class="bi {{ $need->icon ?: ($need->parent->icon ?? 'bi-capsule') }}"></i>
                    {{ $need->name }} <small>({{ $need->products_count }})</small>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== Promo banners ===== --}}
<section class="section-sm">
    <div class="container">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="promo p1">
                    <span class="promo-icon"><i class="bi bi-file-earmark-medical"></i></span>
                    <div>
                        <h4>{{ __('store.promo_rx_title') }}</h4>
                        <p>{{ __('store.promo_rx_text') }}</p>
                        <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-light"><i class="bi bi-camera"></i> {{ __('account.upload_rx') }}</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="promo p2">
                    <span class="promo-icon"><i class="bi bi-chat-heart"></i></span>
                    <div>
                        <h4>{{ __('store.promo_consult_title') }}</h4>
                        <p>{{ __('store.promo_consult_text') }}</p>
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-light"><i class="bi bi-whatsapp text-success"></i> {{ __('store.chat_now') }}</a>
                        @elseif ($s['hotline'])
                            <a href="tel:{{ $s['hotline'] }}" class="btn btn-light"><i class="bi bi-telephone"></i> <bdi>{{ $s['hotline'] }}</bdi></a>
                        @else
                            <a href="{{ route('store.page', 'contact') }}" class="btn btn-light"><i class="bi bi-headset"></i> {{ __('store.contact_us') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Tabbed products ===== --}}
@if ($tabs->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-head flex-wrap">
            <div>
                <h2><span class="hicon"><i class="bi bi-bag-heart"></i></span>{{ __('store.picked_for_you') }}</h2>
            </div>
            <ul class="nav pill-tabs" role="tablist">
                @foreach ($tabs as $key => [$label, $icon])
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $key }}" type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}"><i class="bi {{ $icon }}"></i> {{ $label }}</button>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="tab-content">
            @foreach ($tabs as $key => [, , $items])
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $key }}" role="tabpanel">
                    <div class="product-grid">
                        @foreach ($items->take(10) as $product)
                            @include('store.partials.product-card')
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('store.shop') }}" class="btn btn-soft btn-lg px-5">{{ __('store.all_products') }} <i class="bi bi-arrow-{{ $arrow }}"></i></a>
        </div>
    </div>
</section>
@endif

{{-- ===== How it works ===== --}}
<section class="section section-soft">
    <div class="container">
        <div class="section-head justify-content-center text-center">
            <h2>{{ __('store.how_title') }}</h2>
        </div>
        <div class="how-grid">
            @foreach (['bi-search', 'bi-cart-check', 'bi-clipboard2-pulse', 'bi-house-heart'] as $i => $icon)
                <div class="how-step">
                    <i class="bi {{ $icon }}"></i>
                    <h6>{{ __('store.how_'.($i + 1)) }}</h6>
                    <p>{{ __('store.how_'.($i + 1).'_text') }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Recently viewed ===== --}}
@if ($recent->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2><span class="hicon"><i class="bi bi-clock-history"></i></span>{{ __('store.recently_viewed') }}</h2>
            <div class="scroller-nav" data-scroller-nav="recent">
                <button type="button" aria-label="{{ __('store.prev') }}"><i class="bi bi-chevron-left"></i></button>
                <button type="button" aria-label="{{ __('store.next') }}"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
        <div class="scroller" data-scroller="recent">
            <div class="scroller-track">
                @foreach ($recent as $product)
                    <div>@include('store.partials.product-card')</div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

{{-- ===== Brands ===== --}}
@if ($brands->isNotEmpty())
<section class="section {{ $recent->isNotEmpty() ? 'section-soft' : '' }}">
    <div class="container">
        <div class="section-head">
            <h2><span class="hicon"><i class="bi bi-award"></i></span>{{ __('store.brands') }}</h2>
        </div>
        <div class="brand-strip">
            @foreach ($brands as $brand)
                <a href="{{ route('store.brand', $brand->slug) }}" class="brand-chip">
                    @if ($brand->logo_url)
                        <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}">
                    @else
                        {{ $brand->name }}
                    @endif
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== FAQ + help ===== --}}
<section class="section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="section-head">
                    <h2><span class="hicon"><i class="bi bi-question-circle"></i></span>{{ __('store.faq_title') }}</h2>
                    <a href="{{ route('store.page', 'faq') }}" class="head-link">{{ __('store.see_all_faq') }} <i class="bi bi-arrow-{{ $arrow }}"></i></a>
                </div>
                <div class="accordion faq" id="homeFaq">
                    @foreach ($faqs as $i => $faq)
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}">{{ $faq['q'] }}</button>
                            </h3>
                            <div id="faq-{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#homeFaq">
                                <div class="accordion-body">{{ $faq['a'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <div class="help-card">
                    <div class="hc-icon"><i class="bi bi-headset"></i></div>
                    <h4>{{ __('pages.still_need_help') }}</h4>
                    <p class="opacity-75">{{ __('store.cta_text') }}</p>
                    <div class="d-grid gap-2">
                        @if ($s['hotline'])
                            <a href="tel:{{ $s['hotline'] }}" class="btn btn-light btn-lg"><i class="bi bi-telephone"></i> <bdi>{{ $s['hotline'] }}</bdi></a>
                        @endif
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg"><i class="bi bi-whatsapp"></i> {{ __('store.chat_now') }}</a>
                        @endif
                        <a href="{{ route('store.page', 'contact') }}" class="btn btn-outline-light">{{ __('store.contact_us') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Branches ===== --}}
<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <h2><span class="hicon"><i class="bi bi-geo-alt"></i></span>{{ __('store.our_branches') }}</h2>
            <a href="{{ route('store.page', 'contact') }}" class="head-link">{{ __('store.contact_us') }} <i class="bi bi-arrow-{{ $arrow }}"></i></a>
        </div>
        <div class="row g-3">
            @foreach ($branches as $b)
                <div class="col-md-6 col-lg-4">
                    @include('store.partials.branch-card', ['b' => $b])
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
