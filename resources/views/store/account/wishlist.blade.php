@extends('store.layouts.app')

@section('title', __('store.wishlist'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="page-title"><span class="pt-icon"><i class="bi bi-heart"></i></span>{{ __('store.wishlist') }}</h1>
                @if ($products->total())<span class="text-muted small">{{ __('store.n_products', ['count' => $products->total()]) }}</span>@endif
            </div>

            @if ($products->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-heart"></i></span>
                    <h5>{{ __('store.wishlist_empty') }}</h5>
                    <p class="text-muted">{{ __('store.wishlist_empty_text') }}</p>
                    <a href="{{ route('store.shop') }}" class="btn btn-primary">{{ __('store.continue_shopping') }}</a>
                </div>
            @else
                <div class="product-grid product-grid-3">
                    @foreach ($products as $product)
                        @include('store.partials.product-card')
                    @endforeach
                </div>
                <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
