@extends('store.layouts.app')

@section('title', __('store.cart'))

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $isRtl = app()->getLocale() === 'ar';
    $blocked = $minOrder > 0 && $subtotal < $minOrder;
@endphp

@section('content')
<section class="page-band">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ __('store.cart') }}</li>
                    </ol>
                </nav>
                <h1 class="page-title"><span class="pt-icon"><i class="bi bi-bag"></i></span>{{ __('store.cart') }}
                    @if ($count)<small class="pt-count">{{ __('store.items_n', ['count' => $count]) }}</small>@endif
                </h1>
            </div>
            @if ($lines->isNotEmpty())@include('store.partials.checkout-steps', ['active' => 1])@endif
        </div>
    </div>
</section>

<div class="container pb-4">
    @foreach ($notices as $notice)
        <div class="alert alert-warning py-2 small"><i class="bi bi-info-circle"></i> {{ $notice }}</div>
    @endforeach

    {{-- فحص التفاعلات بين الأدوية (openFDA) بيتحمّل بعد الصفحة --}}
    @if ($lines->filter(fn ($l) => \App\Services\DrugInfo\OpenFda::ingredients($l->product))->count() >= 2)
        <div class="interactions-box" data-interactions-url="{{ route('store.cart.interactions') }}" aria-live="polite"></div>
    @endif

    @if ($lines->isEmpty())
        <div class="empty-state empty-card">
            <span class="empty-icon"><i class="bi bi-bag-x"></i></span>
            <h5>{{ __('store.cart_empty') }}</h5>
            <p class="text-muted">{{ __('store.cart_empty_text') }}</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ route('store.shop') }}" class="btn btn-primary btn-lg px-4"><i class="bi bi-grid"></i> {{ __('store.shop_now') }}</a>
                <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-accent btn-lg px-4"><i class="bi bi-camera"></i> {{ __('account.upload_rx') }}</a>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                @if ($toFree !== null)
                    <div class="free-bar mb-3 {{ $toFree > 0 ? '' : 'unlocked' }}">
                        <span class="fb-icon"><i class="bi bi-truck"></i></span>
                        <div class="flex-grow-1">
                            @if ($toFree > 0)
                                <div class="small mb-2">{!! __('store.to_free_delivery', ['amount' => '<strong>'.$money($toFree).'</strong>']) !!}</div>
                            @else
                                <div class="small mb-2 fw-bold"><i class="bi bi-check-circle-fill"></i> {{ __('store.free_delivery_unlocked') }}</div>
                            @endif
                            <div class="fb-track"><div class="fb-fill" data-grow style="--w: {{ min(100, round($subtotal / max(1, $freeOver) * 100)) }}%"></div></div>
                        </div>
                    </div>
                @endif

                <div class="cart-box">
                    <div class="cart-head d-none d-md-flex">
                        <span class="flex-grow-1">{{ __('store.product') }}</span>
                        <span style="width: 110px" class="text-center">{{ __('orders.qty') }}</span>
                        <span style="width: 140px" class="text-end">{{ __('admin.total') }}</span>
                    </div>
                    @foreach ($lines as $line)
                        @php $p = $line->product; $icon = $p->category->icon ?? $p->category->parent?->icon ?? 'bi-capsule'; @endphp
                        <div class="cart-line" data-line="{{ $p->id }}">
                            <a href="{{ route('store.product', $p->slug) }}" class="cart-thumb">
                                @if ($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<i class="bi {{ $icon }}"></i>@endif
                            </a>
                            <div class="flex-grow-1 min-w-0">
                                <a href="{{ route('store.product', $p->slug) }}" class="fw-bold text-navy d-block cart-name">{{ $p->name }}</a>
                                <div class="small text-muted">
                                    {{ collect([$p->brand?->name, $p->strength, $p->pack_size])->filter()->implode(' · ') }}
                                    @if ($p->requires_prescription)<span class="badge badge-rx ms-1">Rx</span>@endif
                                </div>
                                <div class="small mt-1">
                                    <span class="fw-semibold">{{ $money($line->price) }}</span>
                                    @if ($p->isOnSale())<del class="text-muted ms-1">{{ number_format((float) $p->price, 2) }}</del>@endif
                                </div>
                            </div>
                            <form method="POST" action="{{ route('store.cart.update', $p) }}" class="cart-qty-form">
                                @csrf @method('PATCH')
                                <div class="qty-stepper sm" data-max="{{ $line->limit }}" data-autosubmit>
                                    <button type="button" data-step="-1" aria-label="-"><i class="bi bi-dash"></i></button>
                                    <input type="number" name="quantity" value="{{ $line->qty }}" min="0" max="{{ $line->limit }}" dir="ltr" aria-label="{{ __('orders.qty') }}">
                                    <button type="button" data-step="1" aria-label="+"><i class="bi bi-plus"></i></button>
                                </div>
                            </form>
                            <div class="cart-line-total text-nowrap fw-bold">{{ $money($line->total) }}</div>
                            <form method="POST" action="{{ route('store.cart.remove', $p->id) }}" data-remove-line>
                                @csrf @method('DELETE')
                                <button class="btn-remove" aria-label="{{ __('store.remove') }}: {{ $p->name }}" title="{{ __('store.remove') }}"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('store.shop') }}" class="btn btn-soft mt-3"><i class="bi bi-arrow-{{ $isRtl ? 'right' : 'left' }}"></i> {{ __('store.continue_shopping') }}</a>
            </div>

            <div class="col-lg-4">
                <div class="summary-box">
                    <h5 class="summary-title"><i class="bi bi-receipt"></i> {{ __('store.order_summary') }}</h5>
                    <div class="sum-row"><span>{{ __('store.items_n', ['count' => $count]) }}</span><span>{{ $money($subtotal + $savings) }}</span></div>
                    @if ($savings > 0)
                        <div class="sum-row text-success"><span><i class="bi bi-tag"></i> {{ __('store.savings') }}</span><span>− {{ $money($savings) }}</span></div>
                    @endif
                    <div class="sum-row text-muted small"><span>{{ __('orders.delivery_fee') }}</span><span>{{ __('store.calculated_at_checkout') }}</span></div>
                    <div class="sum-total"><span>{{ __('orders.subtotal') }}</span><span>{{ $money($subtotal) }}</span></div>

                    @if ($has_rx)
                        <div class="rx-notice mt-3 small mb-0">
                            <i class="bi bi-file-earmark-medical"></i>
                            <div>{{ __('store.cart_has_rx') }}</div>
                        </div>
                    @endif

                    @if ($blocked)
                        <div class="alert alert-warning small mt-3 mb-0">{{ __('store.min_order', ['amount' => $money($minOrder)]) }}</div>
                        <button class="btn btn-primary btn-lg w-100 mt-3" disabled><i class="bi bi-lock"></i> {{ __('store.checkout') }}</button>
                    @else
                        <a href="{{ route('store.checkout') }}" class="btn btn-primary btn-lg w-100 mt-3 btn-shine"><i class="bi bi-lock"></i> {{ __('store.checkout') }}</a>
                        @guest
                            <div class="small text-muted text-center mt-2">{{ __('checkout.login_hint') }}</div>
                        @endguest
                    @endif

                    @include('store.partials.secure-list')
                </div>
            </div>
        </div>

        @if ($suggestions->isNotEmpty())
            <div class="pd-section">
                <h5><i class="bi bi-plus-circle text-accent"></i> {{ __('store.you_may_need') }}</h5>
                <div class="product-grid">
                    @foreach ($suggestions as $product)
                        @include('store.partials.product-card')
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>

{{-- شريط إتمام الطلب الثابت على الموبايل --}}
@if ($lines->isNotEmpty() && ! $blocked)
    <div class="sticky-buy show d-lg-none">
        <div class="flex-grow-1">
            <div class="small text-muted">{{ __('orders.subtotal') }}</div>
            <div class="fw-bold text-navy fs-5">{{ $money($subtotal) }}</div>
        </div>
        <a href="{{ route('store.checkout') }}" class="btn btn-primary btn-lg"><i class="bi bi-lock"></i> {{ __('store.checkout') }}</a>
    </div>
@endif
@endsection
