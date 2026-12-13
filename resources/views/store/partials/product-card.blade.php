@php
    /** @var \App\Models\Product $product */
    $url = route('store.product', $product->slug);
    $icon = $product->category->icon ?? $product->category->parent?->icon ?? 'bi-capsule';
    $inStock = $product->inStock();
    $off = $product->discountPercent();
    $saved = \App\Support\Wishlist::has($product->id);
    $cmp = \App\Support\Compare::has($product->id);
@endphp
<div class="product-card {{ $inStock ? '' : 'is-out' }}">
    <a href="{{ $url }}" class="product-media" tabindex="-1" aria-hidden="true">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async" width="300" height="300">
        @else
            <span class="product-placeholder is-art">{!! \App\Support\ProductArt::svg($product) !!}</span>
        @endif
        <span class="product-badges">
            @if ($off)<span class="badge bg-danger" dir="ltr">-{{ $off }}%</span>@endif
            @if ($product->requires_prescription)<span class="badge badge-rx" title="{{ __('store.rx_required') }}">Rx</span>@endif
            @unless ($inStock)<span class="badge badge-out">{{ __('store.out_of_stock_short') }}</span>@endunless
        </span>
    </a>
    <button type="button" class="wish-btn {{ $saved ? 'on' : '' }}" data-wishlist="{{ route('store.wishlist.toggle', $product) }}"
            aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? __('store.remove_wishlist') : __('store.add_wishlist') }}" title="{{ $saved ? __('store.remove_wishlist') : __('store.add_wishlist') }}">
        <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i>
    </button>
    <button type="button" class="cmp-btn {{ $cmp ? 'on' : '' }}" data-compare="{{ route('store.compare.toggle', $product) }}"
            aria-pressed="{{ $cmp ? 'true' : 'false' }}" aria-label="{{ __('compare.add') }}: {{ $product->name }}" title="{{ __('compare.add') }}">
        <i class="bi bi-layout-three-columns"></i>
    </button>
    <div class="product-body">
        @if ($product->brand)<div class="product-brand">{{ $product->brand->name }}</div>@endif
        <a href="{{ $url }}" class="product-name">{{ $product->name }}</a>
        <div class="product-meta">{{ collect([$product->strength, $product->pack_size])->filter()->implode(' · ') }}</div>
        @if ($off && $product->sale_ends_at && $product->sale_ends_at->lte(now()->addDays(3)))
            <div class="card-ends"><i class="bi bi-alarm"></i> <span data-countdown="{{ $product->sale_ends_at->toIso8601String() }}"></span></div>
        @endif
        <div class="product-footer">
            <div class="product-price {{ $off ? 'is-sale' : '' }}">
                <span class="price">{{ number_format((float) $product->final_price, 2) }} <small>{{ __('admin.currency') }}</small></span>
                @if ($off)<del>{{ number_format((float) $product->price, 2) }}</del>@endif
            </div>
            @if ($inStock)
                <button type="button" class="btn btn-add" data-add-to-cart="{{ $product->id }}" aria-label="{{ __('store.add_to_cart') }}: {{ $product->name }}" title="{{ __('store.add_to_cart') }}">
                    <i class="bi bi-bag-plus"></i>
                </button>
            @else
                <span class="out-label">{{ __('store.out_of_stock_short') }}</span>
            @endif
        </div>
    </div>
</div>
