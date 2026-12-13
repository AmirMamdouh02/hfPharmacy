@extends('store.layouts.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $next = $ending->first();
    $q = fn (array $add) => route('store.offers', array_filter(array_merge(['category' => $category?->slug, 'sort' => $sort === 'discount' ? null : $sort], $add)));
@endphp

@section('title', $category ? __('offers.title_in', ['name' => $category->name]) : __('offers.title'))
@section('description', $stats['count'] ? __('offers.meta', ['count' => $stats['count'], 'max' => $stats['max']]) : __('offers.meta_empty'))
@if ($sort !== 'discount' || $products->currentPage() > 1)
    @section('robots', 'noindex, follow')
@endif

@push('jsonld')
    {{ \App\Support\Seo::jsonLd([
        '@type' => 'OfferCatalog',
        'name' => __('offers.title'),
        'url' => \App\Support\Seo::localized(route('store.offers')),
        'itemListElement' => $products->map(fn ($p) => array_filter([
            '@type' => 'Offer',
            'price' => number_format((float) $p->sale_price, 2, '.', ''),
            'priceCurrency' => 'EGP',
            'priceValidUntil' => $p->sale_ends_at?->toDateString(),
            'url' => \App\Support\Seo::localized(route('store.product', $p->slug)),
            'itemOffered' => ['@type' => 'Product', 'name' => $p->name],
        ]))->values()->all(),
    ]) }}
@endpush

@section('content')
<section class="offers-hero">
    <span class="oh-tag t1" aria-hidden="true"><i class="bi bi-tag-fill"></i></span>
    <span class="oh-tag t2" aria-hidden="true"><i class="bi bi-percent"></i></span>
    <span class="oh-tag t3" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span>
    <div class="container position-relative">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('store.offers') }}</li>
            </ol>
        </nav>
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="oh-kicker"><i class="bi bi-fire"></i> {{ __('offers.kicker') }}</span>
                <h1>@if ($stats['count']){!! __('offers.headline', ['max' => '<span class="oh-max" dir="ltr">'.$stats['max'].'%</span>']) !!}@else{{ __('offers.headline_empty') }}@endif</h1>
                <p>{{ __('offers.subtitle') }}</p>
                <div class="oh-stats">
                    <span><strong>{{ $stats['count'] }}</strong> {{ __('offers.stat_count') }}</span>
                    <span><strong dir="ltr">{{ $stats['max'] }}%</strong> {{ __('offers.stat_max') }}</span>
                    <span><strong>{{ $ending->count() }}</strong> {{ __('offers.stat_ending') }}</span>
                </div>
            </div>
            <div class="col-lg-5">
                @if ($next)
                    <a href="{{ route('store.product', $next->slug) }}" class="oh-timer">
                        <small><i class="bi bi-alarm"></i> {{ __('offers.next_ends') }}</small>
                        <strong class="text-truncate d-block">{{ $next->name }} <span class="badge bg-light text-danger" dir="ltr">-{{ $next->discountPercent() }}%</span></strong>
                        <div class="cd-boxes" data-countdown="{{ $next->sale_ends_at->toIso8601String() }}" data-format="boxes">
                            @foreach (['d' => 'days', 'h' => 'hours', 'm' => 'minutes', 's' => 'seconds'] as $k => $label)
                                <span><b data-cd="{{ $k }}">00</b><small>{{ __('offers.'.$label) }}</small></span>
                            @endforeach
                        </div>
                    </a>
                @else
                    <div class="oh-timer static">
                        <i class="bi bi-calendar2-heart"></i>
                        <strong>{{ __('offers.weekly_title') }}</strong>
                        <small>{{ __('offers.weekly_text') }}</small>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<div class="container pb-4">
    @if ($ending->isNotEmpty())
        <section class="ending-band">
            <div class="section-head">
                <div>
                    <h2><span class="hicon"><i class="bi bi-hourglass-split"></i></span>{{ __('offers.ending_title') }}</h2>
                    <p>{{ __('offers.ending_text') }}</p>
                </div>
                <div class="scroller-nav" data-scroller-nav="ending">
                    <button type="button" aria-label="{{ __('store.prev') }}"><i class="bi bi-chevron-left"></i></button>
                    <button type="button" aria-label="{{ __('store.next') }}"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
            <div class="scroller" data-scroller="ending">
                <div class="scroller-track">
                    @foreach ($ending as $product)
                        <div>@include('store.partials.product-card')</div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <div class="offers-toolbar" id="all">
        <div class="blog-cats m-0 p-0">
            <a href="{{ route('store.offers', array_filter(['sort' => $sort === 'discount' ? null : $sort])) }}#all" class="{{ $category ? '' : 'active' }}">{{ __('offers.all') }} <small>{{ $stats['count'] }}</small></a>
            @foreach ($categories as $c)
                <a href="{{ $q(['category' => $c->slug]) }}#all" class="{{ $category?->id === $c->id ? 'active' : '' }}"><i class="bi {{ $c->icon ?: 'bi-grid' }}"></i> {{ $c->name }} <small>{{ $c->offers_count }}</small></a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('store.offers') }}#all" class="offers-sort">
            @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
            <label for="offers-sort" class="small text-muted fw-bold">{{ __('offers.sort') }}</label>
            <select id="offers-sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach (\App\Http\Controllers\Store\OffersController::SORTS as $s)
                    <option value="{{ $s }}" @selected($sort === $s)>{{ __('offers.sort_'.$s) }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-primary">{{ __('offers.apply') }}</button></noscript>
        </form>
    </div>

    @if ($products->isEmpty())
        <div class="empty-state empty-card">
            <span class="empty-icon"><i class="bi bi-tags"></i></span>
            <h5>{{ __('offers.empty') }}</h5>
            <p class="text-muted">{{ __('offers.empty_text') }}</p>
            <a href="{{ route('store.shop') }}" class="btn btn-primary"><i class="bi bi-grid"></i> {{ __('store.browse_categories') }}</a>
        </div>
    @else
        <div class="product-grid">
            @foreach ($products as $product)
                @include('store.partials.product-card')
            @endforeach
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
    @endif
</div>
@endsection
