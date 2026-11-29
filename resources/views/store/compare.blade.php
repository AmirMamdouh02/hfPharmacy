@extends('store.layouts.app')

@php
    $cur = __('admin.currency');
    $dash = '—';
    // كل صف: [العنوان، دالة القيمة (نص عادي)، مفتاح للمقارنة]
    $rows = [
        ['brand', fn ($p) => $p->brand?->name],
        ['category', fn ($p) => $p->category?->name],
        ['ingredient', fn ($p) => $p->active_ingredient],
        ['form', fn ($p) => $p->dosage_form],
        ['strength', fn ($p) => $p->strength],
        ['pack', fn ($p) => $p->pack_size],
        ['rx', fn ($p) => $p->requires_prescription ? __('compare.rx_yes') : __('compare.rx_no')],
        ['stock', fn ($p) => $p->inStock() ? __('compare.in_stock') : __('store.out_of_stock_short')],
    ];
    $isSame = fn (callable $get) => $products->count() > 1 && $products->map(fn ($p) => (string) $get($p))->unique()->count() === 1;
@endphp

@section('title', __('compare.title'))
@section('robots', 'noindex, follow')

@section('content')
<section class="blog-hero compare-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('compare.title') }}</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 pb-3">
            <div>
                <h1><i class="bi bi-layout-three-columns"></i> {{ __('compare.title') }}</h1>
                <p>{{ __('compare.subtitle', ['max' => \App\Support\Compare::MAX]) }}</p>
            </div>
            @if ($products->count() > 1)
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="cmp-diff" data-compare-diff>
                        <label class="form-check-label fw-bold" for="cmp-diff">{{ __('compare.only_diff') }}</label>
                    </div>
                    <form method="POST" action="{{ route('store.compare.clear') }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> {{ __('compare.clear') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</section>

<div class="container pb-5">
    @if ($products->isEmpty())
        <div class="empty-state empty-card">
            <span class="empty-icon"><i class="bi bi-layout-three-columns"></i></span>
            <h5>{{ __('compare.empty') }}</h5>
            <p class="text-muted">{{ __('compare.empty_text') }}</p>
            <a href="{{ route('store.shop') }}" class="btn btn-primary"><i class="bi bi-grid"></i> {{ __('store.browse_categories') }}</a>
        </div>
    @else
        <div class="compare-wrap" style="--cols: {{ $products->count() }}">
            <table class="compare-table">
                <caption class="visually-hidden">{{ __('compare.title') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="cmp-label"><span class="cmp-count">{{ __('compare.count', ['n' => $products->count(), 'max' => \App\Support\Compare::MAX]) }}</span></th>
                        @foreach ($products as $p)
                            @php $icon = $p->category->icon ?? $p->category->parent?->icon ?? 'bi-capsule'; @endphp
                            <th scope="col" class="cmp-product">
                                <form method="POST" action="{{ route('store.compare.toggle', $p) }}" class="cmp-remove">
                                    @csrf
                                    <button aria-label="{{ __('compare.remove') }}: {{ $p->name }}" title="{{ __('compare.remove') }}"><i class="bi bi-x-lg"></i></button>
                                </form>
                                <a href="{{ route('store.product', $p->slug) }}" class="cmp-media">
                                    @if ($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<i class="bi {{ $icon }}"></i>@endif
                                </a>
                                <a href="{{ route('store.product', $p->slug) }}" class="cmp-name">{{ $p->name }}</a>
                            </th>
                        @endforeach
                        @if ($products->count() < \App\Support\Compare::MAX)
                            <th scope="col" class="cmp-add">
                                <a href="{{ route('store.category', $products->last()->category->slug) }}"><i class="bi bi-plus-lg"></i><span>{{ __('compare.add_more') }}</span></a>
                            </th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    <tr class="{{ $isSame(fn ($p) => $p->final_price) ? 'same' : '' }}">
                        <th scope="row">{{ __('compare.price') }}</th>
                        @foreach ($products as $p)
                            @php $best = $lowest !== null && (float) $p->final_price === (float) $lowest; @endphp
                            <td class="{{ $best ? 'best' : '' }}">
                                <span class="cmp-price">{{ number_format((float) $p->final_price, 2) }} <small>{{ $cur }}</small></span>
                                @if ($p->isOnSale())<del class="small text-muted d-block">{{ number_format((float) $p->price, 2) }}</del>@endif
                                @if ($best)<span class="cmp-best"><i class="bi bi-trophy"></i> {{ __('compare.cheapest') }}</span>@endif
                            </td>
                        @endforeach
                        @if ($products->count() < \App\Support\Compare::MAX)<td class="cmp-add"></td>@endif
                    </tr>
                    <tr class="{{ $isSame(fn ($p) => $p->discountPercent()) ? 'same' : '' }}">
                        <th scope="row">{{ __('compare.discount') }}</th>
                        @foreach ($products as $p)
                            <td>@if ($off = $p->discountPercent())<span class="badge bg-danger" dir="ltr">-{{ $off }}%</span>@else{{ $dash }}@endif</td>
                        @endforeach
                        @if ($products->count() < \App\Support\Compare::MAX)<td class="cmp-add"></td>@endif
                    </tr>
                    @if ($showUnit)
                        @php $unitName = __('compare.units.'.$units->first()['unit']); $unitName = str_starts_with($unitName, 'compare.') ? $units->first()['unit'] : $unitName; @endphp
                        <tr>
                            <th scope="row">{{ __('compare.unit_price', ['unit' => $unitName]) }}</th>
                            @php $per = $products->mapWithKeys(fn ($p) => [$p->id => (float) $p->final_price / $units[$p->id]['qty']]); @endphp
                            @foreach ($products as $p)
                                <td class="{{ $per[$p->id] === $per->min() ? 'best' : '' }}">{{ number_format($per[$p->id], 2) }} <small>{{ $cur }}</small></td>
                            @endforeach
                            @if ($products->count() < \App\Support\Compare::MAX)<td class="cmp-add"></td>@endif
                        </tr>
                    @endif
                    @foreach ($rows as [$key, $get])
                        <tr class="{{ $isSame($get) ? 'same' : '' }}">
                            <th scope="row">{{ __('compare.rows.'.$key) }}</th>
                            @foreach ($products as $p)
                                @php $v = $get($p); @endphp
                                <td @if (in_array($key, ['ingredient', 'form', 'strength', 'pack'], true)) dir="auto" @endif>
                                    @if ($key === 'rx' && $p->requires_prescription)<span class="badge badge-rx">Rx</span> @endif
                                    @if ($key === 'stock')<i class="bi bi-{{ $p->inStock() ? 'check-circle-fill text-success' : 'x-circle text-muted' }}"></i> @endif
                                    {{ filled($v) ? $v : $dash }}
                                </td>
                            @endforeach
                            @if ($products->count() < \App\Support\Compare::MAX)<td class="cmp-add"></td>@endif
                        </tr>
                    @endforeach
                    <tr class="cmp-actions">
                        <th scope="row"></th>
                        @foreach ($products as $p)
                            <td>
                                @if ($p->inStock())
                                    <button type="button" class="btn btn-primary w-100" data-add-to-cart="{{ $p->id }}"><i class="bi bi-bag-plus"></i> {{ __('store.add_to_cart') }}</button>
                                @else
                                    <a href="{{ route('store.product', $p->slug) }}" class="btn btn-soft w-100">{{ __('compare.details') }}</a>
                                @endif
                            </td>
                        @endforeach
                        @if ($products->count() < \App\Support\Compare::MAX)<td class="cmp-add"></td>@endif
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 d-md-none"><i class="bi bi-arrows-expand-vertical"></i> {{ __('compare.scroll_hint') }}</p>

        @if ($products->count() === 1)
            <div class="alert alert-info mt-3 d-flex gap-2 align-items-center"><i class="bi bi-lightbulb fs-5"></i> {{ __('compare.one_hint') }}</div>
        @endif

        @if ($suggest->isNotEmpty())
            <section class="pd-section">
                <div class="section-head">
                    <div><h2><span class="hicon"><i class="bi bi-plus-square"></i></span>{{ __('compare.suggest') }}</h2></div>
                </div>
                <div class="product-grid">
                    @foreach ($suggest as $product)
                        @include('store.partials.product-card')
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelector('[data-compare-diff]')?.addEventListener('change', (e) => {
    document.querySelector('.compare-table').classList.toggle('only-diff', e.target.checked);
});
</script>
@endpush
