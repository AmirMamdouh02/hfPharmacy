@extends('store.layouts.app')

@section('title', __('guide.title'))
@section('description', __('guide.subtitle'))

@push('jsonld')
    {{ \App\Support\Seo::jsonLd([
        '@type' => 'CollectionPage',
        'name' => __('guide.title'),
        'url' => \App\Support\Seo::localized(route('store.guide')),
        'hasPart' => $concerns->map(fn ($c) => [
            '@type' => 'WebPage',
            'name' => $c->name,
            'url' => \App\Support\Seo::localized(route('store.guide.show', $c->slug)),
        ])->values()->all(),
    ]) }}
@endpush

@section('content')
<section class="guide-hero">
    <span class="gh-ring r1" aria-hidden="true"></span>
    <span class="gh-ring r2" aria-hidden="true"></span>
    <div class="container position-relative">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('guide.nav') }}</li>
            </ol>
        </nav>
        <span class="gh-kicker"><i class="bi bi-signpost-split"></i> {{ __('guide.kicker') }}</span>
        <h1>{{ __('guide.title') }}</h1>
        <p>{{ __('guide.subtitle') }}</p>
        @if ($concerns->count() > 4)
            <div class="gh-filter" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" placeholder="{{ __('guide.filter') }}" aria-label="{{ __('guide.filter') }}" data-guide-filter>
            </div>
        @endif
    </div>
</section>

<div class="container pb-4">
    @if ($concerns->isEmpty())
        <div class="empty-state empty-card">
            <span class="empty-icon"><i class="bi bi-signpost-split"></i></span>
            <h5>{{ __('guide.empty') }}</h5>
        </div>
    @else
        <div class="concern-grid" data-guide-grid>
            @foreach ($concerns as $c)
                <a href="{{ route('store.guide.show', $c->slug) }}" class="concern-tile tone-{{ $loop->index % 6 }}" data-guide-item="{{ mb_strtolower($c->name_ar.' '.$c->name_en.' '.$c->summary) }}">
                    <span class="ct-icon"><i class="bi {{ $c->icon }}"></i></span>
                    <strong>{{ $c->name }}</strong>
                    @if ($c->summary)<span class="ct-text">{{ \Illuminate\Support\Str::limit($c->summary, 110) }}</span>@endif
                    <span class="ct-foot">
                        <span>{{ $c->products_count ? __('store.products_count', ['count' => $c->products_count]) : __('guide.advice_only') }}</span>
                        <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i>
                    </span>
                </a>
            @endforeach
        </div>
        <div class="empty-state d-none" data-guide-empty>
            <span class="empty-icon"><i class="bi bi-search"></i></span>
            <h5>{{ __('guide.no_match') }}</h5>
            <p class="text-muted">{{ __('guide.no_match_text') }}</p>
            <a href="{{ route('store.consultations') }}" class="btn btn-primary"><i class="bi bi-chat-heart"></i> {{ __('consultations.nav') }}</a>
        </div>
    @endif

    <a href="{{ route('store.tools') }}" class="tools-band">
        <span class="tb-icons" aria-hidden="true"><i class="bi bi-calculator"></i><i class="bi bi-droplet-half"></i><i class="bi bi-calendar-heart"></i></span>
        <span class="flex-grow-1">
            <strong>{{ __('tools.title') }}</strong>
            <small>{{ __('tools.band_text') }}</small>
        </span>
        <span class="btn btn-light">{{ __('tools.try') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></span>
    </a>

    <div class="pd-disclaimer small text-muted mt-4"><i class="bi bi-info-circle"></i> {{ __('guide.disclaimer') }}</div>

    @include('store.consultations._cta')
</div>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.querySelector('[data-guide-filter]');
    if (!input) return;
    const items = [...document.querySelectorAll('[data-guide-item]')];
    const empty = document.querySelector('[data-guide-empty]');
    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        let shown = 0;
        items.forEach((el) => {
            const hit = !q || el.dataset.guideItem.includes(q);
            el.classList.toggle('d-none', !hit);
            shown += hit;
        });
        empty.classList.toggle('d-none', shown > 0);
    });
})();
</script>
@endpush
