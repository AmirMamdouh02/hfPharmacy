@extends('store.layouts.app')

@section('title', __('orders.order').' '.$order->number)

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $flow = $order->delivery_type === 'pickup'
        ? ['pending', 'confirmed', 'processing', 'delivered']
        : ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
    $current = array_search($order->status, $flow, true);
    $ended = in_array($order->status, ['cancelled', 'returned'], true);
@endphp

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">

            @if ($justPlaced)
                <div class="mb-3">@include('store.partials.checkout-steps', ['active' => 3])</div>
                <div class="placed-banner mb-4">
                    <span class="placed-check"><i class="bi bi-check-lg"></i></span>
                    <div>
                        <h2 class="h5 fw-bold mb-1">{{ __('account.placed_title') }}</h2>
                        <div>{{ __('account.placed_text', ['number' => $order->number]) }}</div>
                        @if ($order->prescription)
                            <div class="small mt-1"><i class="bi bi-file-earmark-medical"></i> {{ __('account.placed_rx') }}</div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h1 class="page-title"><span class="pt-icon"><i class="bi bi-receipt"></i></span><bdi>{{ $order->number }}</bdi>
                        <span class="badge rounded-pill bg-{{ $order->statusColor() }} fs-6 ms-1">{{ __('account.status_'.$order->status) }}</span></h1>
                    <div class="small text-muted">{{ $order->created_at->translatedFormat('d M Y – H:i') }}</div>
                </div>
                @if ($canCancel)
                    <form method="POST" action="{{ route('store.account.order.cancel', $order) }}" onsubmit="return confirm(@js(__('account.confirm_cancel')))">
                        @csrf
                        <button class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> {{ __('account.cancel_order') }}</button>
                    </form>
                @endif
            </div>

            {{-- الدفع الأونلاين لسه ما تمّش --}}
            @if ($order->awaitingOnlinePayment())
                <div class="pay-box mb-4">
                    <span class="pb-icon"><i class="bi bi-credit-card-2-front"></i></span>
                    <div class="flex-grow-1">
                        <h2 class="h6 fw-bold mb-1">{{ __('payments.awaiting_title') }}</h2>
                        <p class="small mb-2">{{ __('payments.awaiting_text', ['minutes' => config('services.paymob.unpaid_timeout_minutes')]) }}</p>
                        <div class="d-flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('store.payments.start', $order) }}">@csrf
                                <button class="btn btn-accent btn-shine"><i class="bi bi-lock"></i> {{ $order->payments->isEmpty() ? __('payments.pay_now') : __('payments.pay_again') }} · {{ $money($order->total) }}</button>
                            </form>
                            @if (in_array('cash', \App\Services\Checkout::paymentMethods(), true))
                                <form method="POST" action="{{ route('store.payments.cash', $order) }}">@csrf
                                    <button class="btn btn-outline-secondary"><i class="bi bi-cash-coin"></i> {{ __('payments.switch_to_cash') }}</button>
                                </form>
                            @endif
                        </div>
                        <div class="small text-muted mt-2"><i class="bi bi-shield-lock"></i> {{ __('payments.secure_note') }}</div>
                    </div>
                </div>
            @endif

            {{-- Status --}}
            <div class="cart-box track-box p-4 mb-4">
                @if ($ended)
                    <div class="text-center text-{{ $order->statusColor() }}">
                        <i class="bi {{ \App\Models\Order::STATUS_ICONS[$order->status] }} fs-1"></i>
                        <div class="fw-bold mt-1">{{ __('account.status_'.$order->status) }}</div>
                    </div>
                @else
                    <div class="track">
                        @foreach ($flow as $i => $s)
                            <div class="track-step {{ $i < $current ? 'done' : '' }} {{ $i === $current ? 'current' : '' }}">
                                <span class="dot"><i class="bi {{ $i < $current ? 'bi-check-lg' : \App\Models\Order::STATUS_ICONS[$s] }}"></i></span>
                                <span class="lbl">{{ __('account.status_'.$s) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-center small text-muted mt-3 mb-0">{{ __('account.status_hint_'.$order->status) }}</p>
                @endif
            </div>

            <div class="row g-4">
                <div class="col-md-7">
                    <h2 class="h6 fw-bold text-navy mb-2"><i class="bi bi-box-seam text-primary"></i> {{ __('store.order_items') }}</h2>
                    <div class="cart-box">
                        @foreach ($order->items as $item)
                            <div class="cart-line">
                                <div class="flex-grow-1 min-w-0">
                                    @if ($item->product && ! $item->product->trashed())
                                        <a href="{{ route('store.product', $item->product->slug) }}" class="fw-semibold text-navy">{{ $item->product->name }}</a>
                                    @else
                                        <span class="fw-semibold text-navy">{{ $item->product_name }}</span>
                                    @endif
                                    <div class="small text-muted">{{ $money($item->unit_price) }} × {{ $item->quantity }}</div>
                                </div>
                                <div class="fw-bold text-nowrap">{{ $money($item->total) }}</div>
                            </div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('store.account.refills.order', $order) }}" class="mt-3">
                        @csrf
                        <button class="btn btn-soft btn-sm"><i class="bi bi-calendar2-heart"></i> {{ __('refill.from_order') }}</button>
                    </form>
                    @if (in_array($order->status, ['delivered', 'cancelled'], true))
                        <div class="mt-3 small text-muted">{{ __('account.reorder_hint') }} <a href="{{ route('store.shop') }}">{{ __('store.shop_now') }}</a></div>
                    @endif
                </div>
                <div class="col-md-5">
                    <h2 class="h6 fw-bold text-navy mb-2"><i class="bi bi-receipt text-primary"></i> {{ __('store.order_details') }}</h2>
                    <div class="summary-box position-static">
                        <div class="d-flex justify-content-between mb-2"><span>{{ __('orders.subtotal') }}</span><span>{{ $money($order->subtotal) }}</span></div>
                        @if ((float) $order->discount > 0)
                            <div class="d-flex justify-content-between mb-2 text-success"><span>{{ __('orders.discount') }} @if ($order->coupon)(<bdi>{{ $order->coupon->code }}</bdi>)@endif</span><span>− {{ $money($order->discount) }}</span></div>
                        @endif
                        @if ((float) $order->points_discount > 0)
                            <div class="d-flex justify-content-between mb-2 text-success"><span><i class="bi bi-stars"></i> {{ __('loyalty.points_discount') }} ({{ number_format($order->points_used) }})</span><span>− {{ $money($order->points_discount) }}</span></div>
                        @endif
                        <div class="d-flex justify-content-between mb-2"><span>{{ __('orders.delivery_fee') }}</span><span>{{ (float) $order->delivery_fee > 0 ? $money($order->delivery_fee) : __('orders.free') }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5 text-navy"><span>{{ __('admin.total') }}</span><span>{{ $money($order->total) }}</span></div>
                        <hr>
                        @if ($order->points_earned > 0)
                            <div class="points-earn mb-2"><i class="bi bi-gift"></i> {!! __('loyalty.earned_on_order', ['points' => '<strong>'.number_format($order->points_earned).'</strong>']) !!}</div>
                        @endif
                        <div class="small">
                            <div class="mb-1"><i class="bi bi-{{ $order->delivery_type === 'pickup' ? 'shop' : 'truck' }}"></i> {{ __('orders.delivery_'.$order->delivery_type) }} — {{ $order->branch->name }}@if ($order->deliveryZone) · {{ $order->deliveryZone->name }}@elseif ($order->delivery_zone_name) · {{ $order->delivery_zone_name }}@endif</div>
                            @if ($order->shipping_address)<div class="mb-1 text-muted"><i class="bi bi-geo-alt"></i> {{ $order->shipping_address }}</div>@endif
                            @if ($order->delivery_type === 'pickup')<div class="mb-1 text-muted"><i class="bi bi-geo-alt"></i> {{ $order->branch->address }} @if ($order->branch->working_hours)· <bdi>{{ $order->branch->working_hours }}</bdi>@endif</div>@endif
                            <div class="mb-1"><i class="bi bi-credit-card"></i> {{ __('checkout.pay_'.$order->payment_method) }} — {{ __('orders.payment_status_'.$order->payment_status) }}</div>
                            @if ($order->prescription)
                                <div class="mb-1"><i class="bi bi-file-earmark-medical"></i> <bdi>{{ $order->prescription->code }}</bdi> — {{ __('prescriptions.status_'.$order->prescription->status) }}</div>
                            @endif
                            @if ($order->notes)<div class="text-muted"><i class="bi bi-chat-left-text"></i> {{ $order->notes }}</div>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
