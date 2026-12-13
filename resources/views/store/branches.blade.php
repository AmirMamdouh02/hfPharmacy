@extends('store.layouts.app')

@php
    $locale = app()->getLocale();
    $storeName = \App\Models\Setting::get('store_name_'.$locale) ?: __('admin.brand');
    $mapped = $branches->filter(fn ($b) => $b->latitude && $b->longitude);
    $embed = fn ($b) => 'https://maps.google.com/maps?q='.$b->latitude.','.$b->longitude.'&hl='.$locale.'&z=15&output=embed';
    $wa = fn ($n) => 'https://wa.me/'.(str_starts_with($n, '0') ? '2'.$n : ltrim($n, '+'));
    $openCount = $branches->filter(fn ($b) => $b->openStatus()['open'] ?? false)->count();
@endphp

@section('title', __('store_branches.seo_title'))
@section('description', __('store_branches.meta', ['count' => $branches->count(), 'list' => $branches->pluck('name')->implode(app()->getLocale() === 'ar' ? '، ' : ', ')]))

@push('jsonld')
    {{ \App\Support\Seo::jsonLd(['@graph' => $branches->map(fn ($b) => \App\Support\Seo::branchSchema($b, $storeName))->values()->all()]) }}
@endpush

@section('content')
<section class="branches-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('store_branches.nav') }}</li>
            </ol>
        </nav>
        <h1>{{ __('store_branches.title') }}</h1>
        <p>{{ __('store_branches.subtitle') }}</p>
        <div class="bh-stats">
            <span><i class="bi bi-shop"></i> {{ trans_choice('store_branches.count', $branches->count(), ['n' => $branches->count()]) }}</span>
            <span><i class="bi bi-geo"></i> {{ trans_choice('store_branches.cities', $cities->count(), ['n' => $cities->count()]) }}</span>
            @if ($openCount)<span class="live"><i class="bi bi-circle-fill"></i> {{ __('store_branches.open_now_count', ['n' => $openCount]) }}</span>@endif
        </div>
    </div>
</section>

<div class="container branches-body pb-4">
    @if ($branches->isEmpty())
        <div class="empty-state empty-card"><span class="empty-icon"><i class="bi bi-shop"></i></span><h5>{{ __('store_branches.empty') }}</h5></div>
    @else
        @if ($cities->count() > 1)
            <div class="blog-cats pt-0" role="group" aria-label="{{ __('store_branches.filter') }}">
                <button type="button" class="active" data-city="">{{ __('store_branches.all') }} <small>{{ $branches->count() }}</small></button>
                @foreach ($cities as $city => $n)
                    <button type="button" data-city="{{ $city }}"><i class="bi bi-geo-alt"></i> {{ $city }} <small>{{ $n }}</small></button>
                @endforeach
            </div>
        @endif

        <div class="branches-layout {{ $mapped->isEmpty() ? 'no-map' : '' }}">
            <div class="branch-list">
                @foreach ($branches as $b)
                    @php $st = $b->openStatus(); @endphp
                    <article class="branch-item {{ $loop->first && $b->latitude ? 'selected' : '' }}" data-branch-city="{{ $b->city }}" id="branch-{{ $b->slug }}">
                        <div class="br-head">
                            <span class="br-icon"><i class="bi bi-shop-window"></i></span>
                            <div class="min-w-0 flex-grow-1">
                                <h2>{{ $b->name }}</h2>
                                <small><i class="bi bi-geo-alt"></i> {{ $b->city }}</small>
                            </div>
                            @if ($st)
                                <span class="open-pill {{ $st['open'] ? 'is-open' : 'is-closed' }}">
                                    <i class="bi bi-circle-fill"></i>
                                    @if ($st['always']) {{ __('store_branches.open_247') }}
                                    @elseif ($st['open']) {{ __('store_branches.open_until', ['time' => $st['closes']]) }}
                                    @else {{ __('store_branches.opens_at', ['time' => $st['opens']]) }}
                                    @endif
                                </span>
                            @endif
                        </div>
                        <ul class="br-rows">
                            @if ($b->address)<li><i class="bi bi-signpost"></i><span>{{ $b->address }}</span></li>@endif
                            @if ($b->working_hours)<li><i class="bi bi-clock"></i><span>{{ __('store_branches.hours') }}: <bdi dir="ltr">{{ $b->working_hours }}</bdi></span></li>@endif
                            @if ($b->zones->isNotEmpty())
                                <li><i class="bi bi-truck"></i><span>{{ __('store_branches.delivers_to') }}
                                    <span class="zone-chips">
                                        @foreach ($b->zones as $z)
                                            <span>{{ $z->name }} <small>{{ (float) $z->fee > 0 ? number_format((float) $z->fee).' '.__('admin.currency') : __('store_branches.free') }}</small></span>
                                        @endforeach
                                    </span></span></li>
                            @elseif ((float) $b->delivery_fee > 0)
                                <li><i class="bi bi-truck"></i><span>{{ __('pages.delivery_fee', ['amount' => number_format((float) $b->delivery_fee).' '.__('admin.currency')]) }}</span></li>
                            @endif
                        </ul>
                        <div class="br-actions">
                            @if ($b->phone)<a href="tel:{{ $b->phone }}" class="btn btn-soft btn-sm"><i class="bi bi-telephone"></i> <bdi>{{ $b->phone }}</bdi></a>@endif
                            @if ($b->whatsapp)<a href="{{ $wa($b->whatsapp) }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm"><i class="bi bi-whatsapp"></i> {{ __('pages.whatsapp') }}</a>@endif
                            @if ($b->mapUrl())
                                <a href="{{ $b->mapUrl() }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><i class="bi bi-sign-turn-right"></i> {{ __('store.directions') }}</a>
                                <button type="button" class="btn btn-link btn-sm d-none d-lg-inline-flex" data-map-src="{{ $embed($b) }}" data-map-title="{{ $b->name }}"><i class="bi bi-map"></i> {{ __('store_branches.show_map') }}</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($mapped->isNotEmpty())
                <div class="branch-map d-none d-lg-block">
                    <div class="bm-frame">
                        <iframe src="{{ $embed($mapped->first()) }}" title="{{ __('store_branches.map_of', ['name' => $mapped->first()->name]) }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen data-branch-map></iframe>
                    </div>
                </div>
            @endif
        </div>

        <div class="branch-perks">
            <div><i class="bi bi-capsule"></i><strong>{{ __('store_branches.perk_stock') }}</strong><span>{{ __('store_branches.perk_stock_text') }}</span></div>
            <div><i class="bi bi-bag-check"></i><strong>{{ __('store_branches.perk_pickup') }}</strong><span>{{ __('store_branches.perk_pickup_text') }}</span></div>
            <div><i class="bi bi-person-badge"></i><strong>{{ __('store_branches.perk_pharmacist') }}</strong><span>{{ __('store_branches.perk_pharmacist_text') }}</span></div>
        </div>
    @endif

    @include('store.consultations._cta')
</div>
@endsection

@push('scripts')
<script>
(() => {
    const items = [...document.querySelectorAll('[data-branch-city]')];
    document.querySelectorAll('[data-city]').forEach((b) => b.addEventListener('click', () => {
        document.querySelectorAll('[data-city]').forEach((x) => x.classList.toggle('active', x === b));
        items.forEach((it) => it.classList.toggle('d-none', !!b.dataset.city && it.dataset.branchCity !== b.dataset.city));
    }));
    const map = document.querySelector('[data-branch-map]');
    document.querySelectorAll('[data-map-src]').forEach((b) => b.addEventListener('click', () => {
        if (!map) return;
        map.src = b.dataset.mapSrc;
        map.title = b.dataset.mapTitle;
        items.forEach((it) => it.classList.toggle('selected', it.contains(b)));
    }));
})();
</script>
@endpush
