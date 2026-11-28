@extends('store.layouts.app')

@section('content')

{{-- ===== Hero ===== --}}
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-tag"><i class="bi bi-shield-check"></i> {{ __('store.hero_tag') }}</span>
                <h1 class="hero-title">{!! __('store.hero_title') !!}</h1>
                <p class="hero-text">{{ __('store.hero_text') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('store.shop') }}" class="btn btn-primary btn-lg px-4"><i class="bi bi-bag"></i> {{ __('store.shop_now') }}</a>
                    <a href="{{ route('store.shop', ['offers' => 1]) }}" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-tag"></i> {{ __('store.see_offers') }}</a>
                </div>
                <div class="hero-points">
                    <span><i class="bi bi-truck"></i> {{ __('store.point_delivery') }}</span>
                    <span><i class="bi bi-file-earmark-medical"></i> {{ __('store.point_rx') }}</span>
                    <span><i class="bi bi-shop"></i> {{ __('store.point_branches', ['count' => $branches->count()]) }}</span>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="hero-card">
                    <div class="hero-card-icon"><i class="bi bi-file-earmark-medical"></i></div>
                    <h5 class="fw-bold mb-2">{{ __('store.rx_card_title') }}</h5>
                    <p class="small mb-3 opacity-75">{{ __('store.rx_card_text') }}</p>
                    <ol class="small mb-3 ps-3">
                        <li>{{ __('store.rx_step_1') }}</li>
                        <li>{{ __('store.rx_step_2') }}</li>
                        <li>{{ __('store.rx_step_3') }}</li>
                    </ol>
                    <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-light fw-bold w-100"><i class="bi bi-cloud-arrow-up"></i> {{ __('account.upload_rx') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Categories ===== --}}
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>{{ __('store.shop_by_category') }}</h2>
            <a href="{{ route('store.shop') }}">{{ __('store.view_all') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></a>
        </div>
        <div class="cat-grid">
            @foreach ($categories as $cat)
                <a href="{{ route('store.category', $cat->slug) }}" class="cat-tile">
                    <span class="cat-icon"><i class="bi {{ $cat->icon ?: 'bi-grid' }}"></i></span>
                    <span class="cat-name">{{ $cat->name }}</span>
                    <span class="cat-count">{{ __('store.products_count', ['count' => $cat->products_count]) }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Offers ===== --}}
@if ($offers->isNotEmpty())
<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <h2><i class="bi bi-lightning-charge-fill text-danger"></i> {{ __('store.best_offers') }}</h2>
            <a href="{{ route('store.shop', ['offers' => 1, 'sort' => 'discount']) }}">{{ __('store.view_all') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></a>
        </div>
        <div class="product-grid">
            @foreach ($offers as $product)
                @include('store.partials.product-card')
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== Best sellers ===== --}}
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>{{ __('store.best_sellers') }}</h2>
            <a href="{{ route('store.shop') }}">{{ __('store.view_all') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></a>
        </div>
        <div class="product-grid">
            @foreach ($bestSellers as $product)
                @include('store.partials.product-card')
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Why us ===== --}}
<section class="section section-soft">
    <div class="container">
        <div class="row g-3 text-center">
            @foreach ([['bi-patch-check', 'why_original'], ['bi-person-badge', 'why_pharmacist'], ['bi-truck', 'why_fast'], ['bi-shield-lock', 'why_privacy']] as [$icon, $key])
                <div class="col-6 col-lg-3">
                    <div class="why-card">
                        <i class="bi {{ $icon }}"></i>
                        <h6>{{ __('store.'.$key) }}</h6>
                        <p>{{ __('store.'.$key.'_text') }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Featured ===== --}}
@if ($featured->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-head"><h2>{{ __('store.featured') }}</h2></div>
        <div class="product-grid">
            @foreach ($featured as $product)
                @include('store.partials.product-card')
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== Brands ===== --}}
@if ($brands->isNotEmpty())
<section class="section section-soft">
    <div class="container">
        <div class="section-head"><h2>{{ __('store.brands') }}</h2></div>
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

{{-- ===== Branches ===== --}}
<section class="section">
    <div class="container">
        <div class="section-head"><h2>{{ __('store.our_branches') }}</h2></div>
        <div class="row g-3">
            @foreach ($branches as $b)
                <div class="col-md-4">
                    <div class="branch-box">
                        <h6 class="fw-bold text-navy mb-1"><i class="bi bi-shop text-primary"></i> {{ $b->name }}</h6>
                        <div class="small text-muted mb-2">{{ $b->address }}، {{ $b->city }}</div>
                        <div class="small d-flex flex-wrap gap-3">
                            @if ($b->working_hours)<span><i class="bi bi-clock"></i> <bdi>{{ $b->working_hours }}</bdi></span>@endif
                            @if ($b->phone)<a href="tel:{{ $b->phone }}"><i class="bi bi-telephone"></i> <bdi>{{ $b->phone }}</bdi></a>@endif
                            @if ($b->latitude && $b->longitude)
                                <a href="https://www.google.com/maps?q={{ $b->latitude }},{{ $b->longitude }}" target="_blank" rel="noopener"><i class="bi bi-map"></i> {{ __('store.directions') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
