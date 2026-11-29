@extends('store.layouts.app')

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    if ($order) {
        $flow = $order->delivery_type === 'pickup'
            ? ['pending', 'confirmed', 'processing', 'delivered']
            : ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
        $current = array_search($order->status, $flow, true);
        $ended = in_array($order->status, ['cancelled', 'returned'], true);
        $firstName = \Illuminate\Support\Str::words((string) $order->customer_name, 1, '');
    }
@endphp

@section('title', __('track.title'))
@section('description', __('track.meta'))
@if ($order)
    @section('robots', 'noindex, nofollow')
@endif

@section('content')
<section class="track-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('track.title') }}</li>
            </ol>
        </nav>
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <h1>{{ __('track.title') }}</h1>
                <p>{{ __('track.subtitle') }}</p>
                <div class="th-route" aria-hidden="true">
                    <span><i class="bi bi-bag-check"></i></span><i class="line"></i>
                    <span><i class="bi bi-box-seam"></i></span><i class="line"></i>
                    <span class="moving"><i class="bi bi-truck"></i></span><i class="line"></i>
                    <span><i class="bi bi-house-heart"></i></span>
                </div>
            </div>
            <div class="col-lg-6">
                <form method="POST" action="{{ route('store.track.lookup') }}" class="track-form" novalidate>
                    @csrf
                    <h2><i class="bi bi-search-heart"></i> {{ __('track.form_title') }}</h2>
                    <div class="mb-3">
                        <label class="form-label" for="track-number">{{ __('track.number') }}</label>
                        <input type="text" id="track-number" name="number" dir="ltr" class="form-control @error('number') is-invalid @enderror" value="{{ old('number') }}" placeholder="HF-000123" autocomplete="off" required>
                        @error('number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('track.number_hint') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="track-phone">{{ __('track.phone') }}</label>
                        <input type="tel" id="track-phone" name="phone" dir="ltr" inputmode="tel" class="form-control @error('phone') is-invalid @enderror" placeholder="01xxxxxxxxx" autocomplete="tel" required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-accent btn-lg w-100"><i class="bi bi-geo"></i> {{ __('track.submit') }}</button>
                    @if ($recent->isNotEmpty())
                        <div class="track-recent">
                            <small>{{ __('track.your_orders') }}</small>
                            @foreach ($recent as $r)
                                <a href="{{ route('store.account.order', $r) }}"><bdi>{{ $r->number }}</bdi> <span class="badge bg-{{ $r->statusColor() }}">{{ __('account.status_'.$r->status) }}</span></a>
                            @endforeach
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</section>

<div class="container pb-4">
    @if ($order)
        <section class="track-result" id="result">
            <div class="tr-head">
                <div>
                    <small>{{ __('track.hello', ['name' => $firstName]) }}</small>
                    <h2><bdi>{{ $order->number }}</bdi> <span class="badge rounded-pill bg-{{ $order->statusColor() }}">{{ __('account.status_'.$order->status) }}</span></h2>
                    <span class="text-muted small">{{ __('track.placed_on', ['date' => $order->created_at->translatedFormat('d M Y – H:i')]) }}</span>
                </div>
                <form method="POST" action="{{ route('store.track.forget') }}">@csrf
                    <button class="btn btn-light btn-sm"><i class="bi bi-arrow-repeat"></i> {{ __('track.another') }}</button>
                </form>
            </div>

            <div class="cart-box track-box p-4 my-3">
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

            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="cart-box p-4 h-100">
                        <h3 class="h6 fw-bold text-navy mb-3"><i class="bi bi-clock-history text-primary"></i> {{ __('track.history') }}</h3>
                        <ol class="track-log">
                            @forelse ($order->statusHistory as $h)
                                <li class="{{ $loop->first ? 'latest' : '' }}">
                                    <span class="tl-dot text-{{ \App\Models\Order::STATUS_COLORS[$h->status] ?? 'secondary' }}"><i class="bi {{ \App\Models\Order::STATUS_ICONS[$h->status] ?? 'bi-dot' }}"></i></span>
                                    <div><strong>{{ __('account.status_'.$h->status) }}</strong><small>{{ $h->created_at->translatedFormat('d M Y – H:i') }}</small></div>
                                </li>
                            @empty
                                <li class="latest">
                                    <span class="tl-dot text-warning"><i class="bi {{ \App\Models\Order::STATUS_ICONS[$order->status] }}"></i></span>
                                    <div><strong>{{ __('account.status_'.$order->status) }}</strong><small>{{ $order->created_at->translatedFormat('d M Y – H:i') }}</small></div>
                                </li>
                            @endforelse
                        </ol>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="cart-box p-4 h-100">
                        <h3 class="h6 fw-bold text-navy mb-3"><i class="bi bi-receipt text-primary"></i> {{ __('track.summary') }}</h3>
                        <ul class="track-items">
                            @foreach ($order->items as $it)
                                <li><span>{{ $it->product_name }} <small class="text-muted">× {{ $it->quantity }}</small></span><bdi>{{ $money($it->total) }}</bdi></li>
                            @endforeach
                        </ul>
                        <div class="d-flex justify-content-between fw-bold text-navy border-top pt-2 mb-3"><span>{{ __('track.total') }}</span><bdi>{{ $money($order->total) }}</bdi></div>
                        <div class="small mb-1"><i class="bi bi-{{ $order->delivery_type === 'pickup' ? 'shop' : 'truck' }}"></i> {{ __('orders.delivery_'.$order->delivery_type) }} — {{ $order->branch?->name }}</div>
                        <div class="small mb-3"><i class="bi bi-credit-card"></i> {{ __('checkout.pay_'.$order->payment_method) }} — {{ __('orders.payment_status_'.$order->payment_status) }}</div>
                        @if ($order->branch?->phone)
                            <a href="tel:{{ $order->branch->phone }}" class="btn btn-soft btn-sm w-100"><i class="bi bi-telephone"></i> {{ __('track.call_branch') }} <bdi>{{ $order->branch->phone }}</bdi></a>
                        @endif
                    </div>
                </div>
            </div>
            @guest
                <div class="track-signup"><i class="bi bi-person-plus"></i> <span>{{ __('track.signup_hint') }}</span> <a href="{{ route('store.register') }}" class="fw-bold">{{ __('track.signup') }}</a></div>
            @endguest
        </section>
    @else
        <div class="track-tips">
            <div><i class="bi bi-envelope-paper"></i><strong>{{ __('track.tip1_title') }}</strong><span>{{ __('track.tip1') }}</span></div>
            <div><i class="bi bi-phone"></i><strong>{{ __('track.tip2_title') }}</strong><span>{{ __('track.tip2') }}</span></div>
            <div><i class="bi bi-headset"></i><strong>{{ __('track.tip3_title') }}</strong><span>{{ __('track.tip3') }}</span></div>
        </div>
    @endif
</div>
@endsection
