@extends('store.layouts.app')

@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags($product->description ?? $product->name), 155))

@php
    $icon = $product->category->icon ?? $product->category->parent?->icon ?? 'bi-capsule';
    $images = collect([$product->image_url])->filter()->merge($product->images->map->url);
    $off = $product->discountPercent();
    $available = $product->availableQty();
@endphp

@section('content')
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
            @if ($product->category->parent)
                <li class="breadcrumb-item"><a href="{{ route('store.category', $product->category->parent->slug) }}">{{ $product->category->parent->name }}</a></li>
            @endif
            <li class="breadcrumb-item"><a href="{{ route('store.category', $product->category->slug) }}">{{ $product->category->name }}</a></li>
            <li class="breadcrumb-item active">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        {{-- Gallery --}}
        <div class="col-lg-5">
            <div class="pd-gallery">
                <div class="pd-main">
                    @if ($images->isNotEmpty())
                        <img src="{{ $images->first() }}" alt="{{ $product->name }}" id="pd-main-img">
                    @else
                        <span class="product-placeholder big"><i class="bi {{ $icon }}"></i></span>
                    @endif
                    @if ($off)<span class="badge bg-danger pd-off" dir="ltr">-{{ $off }}%</span>@endif
                </div>
                @if ($images->count() > 1)
                    <div class="pd-thumbs">
                        @foreach ($images as $img)
                            <button type="button" class="pd-thumb {{ $loop->first ? 'active' : '' }}" data-img="{{ $img }}"><img src="{{ $img }}" alt=""></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Info --}}
        <div class="col-lg-7">
            @if ($product->brand)
                <a href="{{ route('store.brand', $product->brand->slug) }}" class="pd-brand">{{ $product->brand->name }}</a>
            @endif
            <h1 class="pd-title">{{ $product->name }}</h1>
            <div class="text-muted small mb-3"><bdi>{{ app()->getLocale() === 'ar' ? $product->name_en : $product->name_ar }}</bdi></div>

            <div class="pd-price">
                <span class="price">{{ number_format((float) $product->final_price, 2) }} <small>{{ __('admin.currency') }}</small></span>
                @if ($off)
                    <del>{{ number_format((float) $product->price, 2) }}</del>
                    <span class="save">{{ __('store.you_save', ['amount' => number_format((float) $product->price - (float) $product->final_price, 2)]) }}</span>
                @endif
            </div>

            @if ($product->requires_prescription)
                <div class="rx-notice">
                    <i class="bi bi-file-earmark-medical"></i>
                    <div>
                        <strong>{{ __('store.rx_required') }}</strong>
                        <div class="small">{{ __('store.rx_required_text') }}</div>
                    </div>
                </div>
            @endif

            {{-- Add to cart --}}
            <div class="pd-buy">
                @if ($available > 0)
                    <div class="qty-stepper" data-max="{{ min($available, \App\Services\Cart::MAX_PER_LINE) }}">
                        <button type="button" data-step="-1" aria-label="-"><i class="bi bi-dash"></i></button>
                        <input type="number" id="pd-qty" value="1" min="1" max="{{ min($available, \App\Services\Cart::MAX_PER_LINE) }}" dir="ltr" aria-label="{{ __('orders.qty') }}">
                        <button type="button" data-step="1" aria-label="+"><i class="bi bi-plus"></i></button>
                    </div>
                    <button type="button" class="btn btn-primary btn-lg flex-grow-1" data-add-to-cart="{{ $product->id }}" data-qty-from="#pd-qty">
                        <i class="bi bi-bag-plus"></i> {{ __('store.add_to_cart') }}
                    </button>
                @else
                    <div class="alert alert-secondary mb-0 w-100"><i class="bi bi-x-circle"></i> {{ __('store.out_of_stock') }}</div>
                @endif
            </div>
            @if ($available > 0 && $available <= 5)
                <div class="small text-danger mt-2"><i class="bi bi-exclamation-circle"></i> {{ __('store.only_left', ['qty' => $available]) }}</div>
            @endif

            {{-- Specs --}}
            <table class="table pd-specs mt-4">
                <tbody>
                    @foreach (['active_ingredient', 'strength', 'dosage_form', 'pack_size'] as $field)
                        @if ($product->{$field})
                            <tr><th>{{ __('products.fields.'.$field) }}</th><td><bdi>{{ $product->{$field} }}</bdi></td></tr>
                        @endif
                    @endforeach
                    <tr><th>{{ __('products.fields.category_id') }}</th><td><a href="{{ route('store.category', $product->category->slug) }}">{{ $product->category->name }}</a></td></tr>
                    <tr><th>{{ __('products.fields.sku') }}</th><td><bdi>{{ $product->sku }}</bdi></td></tr>
                </tbody>
            </table>

            {{-- Branch availability --}}
            <div class="pd-branches">
                <h6 class="fw-bold text-navy"><i class="bi bi-shop"></i> {{ __('store.availability_branches') }}</h6>
                @foreach ($branches as $row)
                    <div class="d-flex justify-content-between small py-1">
                        <span>{{ $row->branch->name }}</span>
                        @if ($row->qty > 5)
                            <span class="text-success"><i class="bi bi-check-circle-fill"></i> {{ __('store.available') }}</span>
                        @elseif ($row->qty > 0)
                            <span class="text-warning"><i class="bi bi-exclamation-circle-fill"></i> {{ __('store.limited') }}</span>
                        @else
                            <span class="text-muted"><i class="bi bi-x-circle"></i> {{ __('store.not_available') }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if ($product->description)
        <div class="pd-section">
            <h5>{{ __('store.description') }}</h5>
            <div class="pd-desc">{!! nl2br(e($product->description)) !!}</div>
        </div>
    @endif

    <div class="pd-disclaimer small text-muted">
        <i class="bi bi-info-circle"></i> {{ __('store.medical_disclaimer') }}
    </div>

    @if ($alternatives->isNotEmpty())
        <div class="pd-section">
            <h5>{{ __('store.alternatives', ['ingredient' => $product->active_ingredient]) }}</h5>
            <div class="product-grid">
                @foreach ($alternatives as $alt)
                    @include('store.partials.product-card', ['product' => $alt])
                @endforeach
            </div>
        </div>
    @endif

    @if ($related->isNotEmpty())
        <div class="pd-section">
            <h5>{{ __('store.related') }}</h5>
            <div class="product-grid">
                @foreach ($related as $rel)
                    @include('store.partials.product-card', ['product' => $rel])
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
