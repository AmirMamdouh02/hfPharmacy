@extends('store.layouts.app')

@section('title', __('store.cart'))

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
@endphp

@section('content')
<div class="container py-4">
    <h1 class="page-title mb-3"><i class="bi bi-bag"></i> {{ __('store.cart') }}</h1>

    @foreach ($notices as $notice)
        <div class="alert alert-warning py-2 small"><i class="bi bi-info-circle"></i> {{ $notice }}</div>
    @endforeach

    @if ($lines->isEmpty())
        <div class="empty-state">
            <i class="bi bi-bag-x"></i>
            <h5>{{ __('store.cart_empty') }}</h5>
            <p class="text-muted">{{ __('store.cart_empty_text') }}</p>
            <a href="{{ route('store.shop') }}" class="btn btn-primary">{{ __('store.shop_now') }}</a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                @if ($toFree !== null)
                    <div class="free-bar mb-3">
                        @if ($toFree > 0)
                            <div class="small mb-1">{!! __('store.to_free_delivery', ['amount' => '<strong>'.$money($toFree).'</strong>']) !!}</div>
                        @else
                            <div class="small mb-1 text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> {{ __('store.free_delivery_unlocked') }}</div>
                        @endif
                        <div class="progress" style="height: 6px"><div class="progress-bar bg-success" style="width: {{ min(100, round($subtotal / max(1, $freeOver) * 100)) }}%"></div></div>
                    </div>
                @endif

                <div class="cart-box">
                    @foreach ($lines as $line)
                        @php $p = $line->product; $icon = $p->category->icon ?? $p->category->parent?->icon ?? 'bi-capsule'; @endphp
                        <div class="cart-line" data-line="{{ $p->id }}">
                            <a href="{{ route('store.product', $p->slug) }}" class="cart-thumb">
                                @if ($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<i class="bi {{ $icon }}"></i>@endif
                            </a>
                            <div class="flex-grow-1 min-w-0">
                                <a href="{{ route('store.product', $p->slug) }}" class="fw-semibold text-navy d-block">{{ $p->name }}</a>
                                <div class="small text-muted">
                                    {{ collect([$p->brand?->name, $p->strength, $p->pack_size])->filter()->implode(' · ') }}
                                    @if ($p->requires_prescription)<span class="badge badge-rx ms-1">Rx</span>@endif
                                </div>
                                <div class="small mt-1">
                                    {{ $money($line->price) }}
                                    @if ($p->isOnSale())<del class="text-muted ms-1">{{ number_format((float) $p->price, 2) }}</del>@endif
                                </div>
                            </div>
                            <form method="POST" action="{{ route('store.cart.update', $p) }}" class="cart-qty-form">
                                @csrf @method('PATCH')
                                <div class="qty-stepper sm" data-max="{{ $line->limit }}" data-autosubmit>
                                    <button type="button" data-step="-1"><i class="bi bi-dash"></i></button>
                                    <input type="number" name="quantity" value="{{ $line->qty }}" min="0" max="{{ $line->limit }}" dir="ltr" aria-label="{{ __('orders.qty') }}">
                                    <button type="button" data-step="1"><i class="bi bi-plus"></i></button>
                                </div>
                            </form>
                            <div class="cart-line-total text-nowrap fw-bold">{{ $money($line->total) }}</div>
                            <form method="POST" action="{{ route('store.cart.remove', $p->id) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger" aria-label="{{ __('store.remove') }}" title="{{ __('store.remove') }}"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('store.shop') }}" class="btn btn-link mt-2"><i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i> {{ __('store.continue_shopping') }}</a>
            </div>

            <div class="col-lg-4">
                <div class="summary-box">
                    <h5 class="fw-bold text-navy mb-3">{{ __('store.order_summary') }}</h5>
                    <div class="d-flex justify-content-between mb-2"><span>{{ __('store.items_n', ['count' => $count]) }}</span><span>{{ $money($subtotal + $savings) }}</span></div>
                    @if ($savings > 0)
                        <div class="d-flex justify-content-between mb-2 text-success"><span>{{ __('store.savings') }}</span><span>− {{ $money($savings) }}</span></div>
                    @endif
                    <div class="d-flex justify-content-between mb-2 text-muted small"><span>{{ __('orders.delivery_fee') }}</span><span>{{ __('store.calculated_at_checkout') }}</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 text-navy"><span>{{ __('orders.subtotal') }}</span><span>{{ $money($subtotal) }}</span></div>

                    @if ($has_rx)
                        <div class="rx-notice mt-3 small">
                            <i class="bi bi-file-earmark-medical"></i>
                            <div>{{ __('store.cart_has_rx') }}</div>
                        </div>
                    @endif

                    @if ($minOrder > 0 && $subtotal < $minOrder)
                        <div class="alert alert-warning small mt-3 mb-0">{{ __('store.min_order', ['amount' => $money($minOrder)]) }}</div>
                    @endif

                    @if ($minOrder > 0 && $subtotal < $minOrder)
                        <button class="btn btn-primary btn-lg w-100 mt-3" disabled><i class="bi bi-lock"></i> {{ __('store.checkout') }}</button>
                    @else
                        <a href="{{ route('store.checkout') }}" class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-lock"></i> {{ __('store.checkout') }}</a>
                        @guest
                            <div class="small text-muted text-center mt-2">{{ __('checkout.login_hint') }}</div>
                        @endguest
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
