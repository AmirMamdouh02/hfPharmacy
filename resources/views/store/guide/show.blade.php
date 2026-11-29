@extends('store.layouts.app')

@php
    $url = route('store.guide.show', $concern->slug);
    $tone = 'tone-'.(max(0, $concern->sort_order - 1) % 6);
    $arrow = app()->getLocale() === 'ar' ? 'left' : 'right';
@endphp

@section('title', $concern->name.' | '.__('guide.title'))
@section('description', $concern->description())

@push('jsonld')
    {{ \App\Support\Seo::jsonLd(['@graph' => [
        [
            '@type' => 'MedicalWebPage',
            'name' => $concern->name,
            'description' => $concern->description(),
            'url' => \App\Support\Seo::localized($url),
            'inLanguage' => app()->getLocale(),
            'lastReviewed' => $concern->updated_at->toDateString(),
            'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $products->values()->map(fn ($p, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'url' => \App\Support\Seo::localized(route('store.product', $p->slug)), 'name' => $p->name,
            ])->all()],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('admin.home'), 'item' => \App\Support\Seo::localized(route('store.home'))],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('guide.nav'), 'item' => \App\Support\Seo::localized(route('store.guide'))],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $concern->name, 'item' => \App\Support\Seo::localized($url)],
            ],
        ],
    ]]) }}
@endpush

@section('content')
<header class="concern-head {{ $tone }}">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('store.guide') }}">{{ __('guide.nav') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $concern->name }}</li>
            </ol>
        </nav>
        <div class="ch-row">
            <span class="ch-icon"><i class="bi {{ $concern->icon }}"></i></span>
            <div class="min-w-0">
                <h1>{{ $concern->name }}</h1>
                @if ($concern->summary)<p>{{ $concern->summary }}</p>@endif
                <div class="ch-jump">
                    @if ($concern->body)<a href="#advice"><i class="bi bi-journal-medical"></i> {{ __('guide.advice') }}</a>@endif
                    @if ($products->isNotEmpty())<a href="#products"><i class="bi bi-bag-heart"></i> {{ __('guide.products_for', ['count' => $products->count()]) }}</a>@endif
                    <a href="{{ route('store.consultations') }}"><i class="bi bi-chat-heart"></i> {{ __('guide.ask') }}</a>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="container">
    @if ($concern->body)
        <div class="row g-4 mb-2" id="advice">
            <div class="col-lg-8">
                <div class="article-body concern-body" dir="auto">{!! $concern->html() !!}</div>
                <div class="pd-disclaimer small text-muted"><i class="bi bi-info-circle"></i> {{ __('guide.disclaimer') }}</div>
            </div>
            <aside class="col-lg-4">
                <div class="guide-aside">
                    <div class="ga-card ga-ask">
                        <i class="bi bi-person-badge"></i>
                        <strong>{{ __('guide.aside_title') }}</strong>
                        <p>{{ __('guide.aside_text') }}</p>
                        <a href="{{ route('store.consultations') }}" class="btn btn-light w-100"><i class="bi bi-chat-heart"></i> {{ __('guide.ask') }}</a>
                    </div>
                    <div class="ga-card ga-emergency">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>{{ __('guide.emergency') }} <a href="tel:123" dir="ltr">123</a></span>
                    </div>
                </div>
            </aside>
        </div>
    @endif

    @if ($products->isNotEmpty())
        <section class="pd-section" id="products">
            <div class="section-head">
                <div>
                    <h2><span class="hicon"><i class="bi bi-bag-heart"></i></span>{{ __('guide.products_title') }}</h2>
                    <p>{{ __('guide.products_text') }}</p>
                </div>
            </div>
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('store.partials.product-card')
                @endforeach
            </div>
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="pd-section">
            <div class="section-head">
                <div><h2><span class="hicon"><i class="bi bi-journal-medical"></i></span>{{ __('guide.read_more') }}</h2></div>
                <a href="{{ route('store.blog', ['category' => $concern->post_category]) }}" class="head-link">{{ __('store.view_all') }} <i class="bi bi-arrow-{{ $arrow }}"></i></a>
            </div>
            <div class="post-grid">
                @foreach ($posts as $post)
                    @include('store.blog._card', ['post' => $post])
                @endforeach
            </div>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="pd-section">
            <h2 class="h5 fw-bold text-navy mb-3">{{ __('guide.other') }}</h2>
            <div class="need-row flex-wrap">
                @foreach ($others as $o)
                    <a href="{{ route('store.guide.show', $o->slug) }}" class="need-chip tone-{{ $loop->index % 6 }}"><i class="bi {{ $o->icon }}"></i>{{ $o->name }}</a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="pb-4">@include('store.consultations._cta')</div>
</div>
@endsection
