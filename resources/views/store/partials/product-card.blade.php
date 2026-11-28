@php
    /** @var \App\Models\Product $product */
    $url = route('store.product', $product->slug);
    $icon = $product->category->icon ?? $product->category->parent?->icon ?? 'bi-capsule';
    $inStock = $product->inStock();
    $off = $product->discountPercent();
@endphp
<div class="product-card {{ $inStock ? '' : 'is-out' }}">
    <a href="{{ $url }}" class="product-media" tabindex="-1">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <span class="product-placeholder"><i class="bi {{ $icon }}"></i></span>
        @endif
        <span class="product-badges">
            @if ($off)<span class="badge bg-danger" dir="ltr">-{{ $off }}%</span>@endif
            @if ($product->requires_prescription)<span class="badge badge-rx" title="{{ __('store.rx_required') }}">Rx</span>@endif
        </span>
    </a>
    <div class="product-body">
        @if ($product->brand)<div class="product-brand">{{ $product->brand->name }}</div>@endif
        <a href="{{ $url }}" class="product-name">{{ $product->name }}</a>
        <div class="product-meta">{{ collect([$product->strength, $product->pack_size])->filter()->implode(' · ') }}</div>
        <div class="product-footer">
            <div class="product-price">
                <span class="price">{{ number_format((float) $product->final_price, 2) }} <small>{{ __('admin.currency') }}</small></span>
                @if ($off)<del>{{ number_format((float) $product->price, 2) }}</del>@endif
            </div>
            @if ($inStock)
                <button type="button" class="btn btn-add" data-add-to-cart="{{ $product->id }}" aria-label="{{ __('store.add_to_cart') }}" title="{{ __('store.add_to_cart') }}">
                    <i class="bi bi-bag-plus"></i>
                </button>
            @else
                <span class="out-label">{{ __('store.out_of_stock_short') }}</span>
            @endif
        </div>
    </div>
</div>
