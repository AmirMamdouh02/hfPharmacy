@extends('store.layouts.app')

@section('title', __('store.brands_page.title').($letter !== '' ? ' - '.$letter : ''))
@section('description', __('store.brands_page.meta', ['count' => number_format($total)]))

@section('content')
<section class="page-hero brands-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('store.brands') }}</li>
            </ol>
        </nav>
        <h1>{{ __('store.brands_page.title') }}</h1>
        <p>{{ __('store.brands_page.subtitle', ['count' => number_format($total)]) }}</p>
        <form method="GET" action="{{ route('store.brands') }}" class="brands-search" role="search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('store.brands_page.search') }}" aria-label="{{ __('store.brands_page.search') }}">
        </form>
    </div>
</section>

<div class="container py-4">
    <nav class="brand-letters mb-4" aria-label="{{ __('store.brands_page.letters') }}" dir="ltr">
        <a href="{{ route('store.brands') }}" class="chip {{ $q === '' && $letter === '' ? 'active' : '' }}">{{ __('store.brands_page.popular') }}</a>
        @foreach ($letters as $l)
            <a href="{{ route('store.brands', ['letter' => $l]) }}" class="chip {{ $letter === $l ? 'active' : '' }}">{{ $l }}</a>
        @endforeach
    </nav>

    @if ($q !== '')
        <h2 class="h5 fw-bold text-navy mb-3">{{ __('store.brands_page.results', ['q' => $q, 'count' => $brands->count()]) }}</h2>
    @endif

    @if ($brands->isEmpty())
        <div class="empty-state empty-card"><span class="empty-icon"><i class="bi bi-award"></i></span><h5>{{ __('store.brands_page.empty') }}</h5></div>
    @else
        <div class="brand-grid">
            @foreach ($brands as $b)
                <a href="{{ route('store.brand', $b->slug) }}" class="brand-tile">
                    @if ($b->logo_url)
                        <img src="{{ $b->logo_url }}" alt="{{ $b->name }}" loading="lazy">
                    @else
                        <span class="brand-initial" aria-hidden="true">{{ mb_substr($b->name_en, 0, 1) }}</span>
                    @endif
                    <span class="brand-name">{{ $b->name }}</span>
                    <small>{{ trans_choice('store.brands_page.products', $b->products_total, ['n' => number_format($b->products_total)]) }}</small>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
