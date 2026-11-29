@extends('store.layouts.app')

@section('title', __('account.my_orders'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <div class="acc-welcome mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">{{ __('store.hello_name', ['name' => \Illuminate\Support\Str::words(auth()->user()->name, 1, '')]) }}</h1>
                    <p class="mb-0 opacity-75 small">{{ __('store.account_intro') }}</p>
                </div>
                <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-accent"><i class="bi bi-camera"></i> {{ __('account.upload_rx') }}</a>
            </div>

            <div class="stat-grid mb-4">
                @foreach ([['orders', 'bi-bag-check', 'stat_orders', route('store.account')], ['active', 'bi-truck', 'stat_active', route('store.account')], ['prescriptions', 'bi-file-earmark-medical', 'stat_rx', route('store.account.prescriptions')], ['wishlist', 'bi-heart', 'stat_wishlist', route('store.account.wishlist')]] as [$key, $icon, $label, $url])
                    <a href="{{ $url }}" class="stat-card">
                        <span class="sc-icon"><i class="bi {{ $icon }}"></i></span>
                        <span><strong data-count="{{ $stats[$key] }}">{{ $stats[$key] }}</strong><small>{{ __('store.'.$label) }}</small></span>
                    </a>
                @endforeach
            </div>

            <h2 class="h5 fw-bold text-navy mb-3">{{ __('account.my_orders') }}</h2>

            @if ($orders->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-bag"></i></span>
                    <h5>{{ __('account.no_orders') }}</h5>
                    <p class="text-muted">{{ __('account.no_orders_text') }}</p>
                    <a href="{{ route('store.shop') }}" class="btn btn-primary">{{ __('store.shop_now') }}</a>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($orders as $order)
                        <a href="{{ route('store.account.order', $order) }}" class="order-card status-{{ $order->statusColor() }}">
                            <span class="oc-icon bg-{{ $order->statusColor() }}-subtle text-{{ $order->statusColor() }}"><i class="bi {{ \App\Models\Order::STATUS_ICONS[$order->status] }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-bold text-navy"><bdi>{{ $order->number }}</bdi></div>
                                        <div class="small text-muted">{{ $order->created_at->translatedFormat('d M Y – H:i') }} · {{ $order->branch->name }}</div>
                                    </div>
                                    <span class="badge rounded-pill bg-{{ $order->statusColor() }}">{{ __('account.status_'.$order->status) }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-end mt-2">
                                    <div class="small text-muted">
                                        <i class="bi bi-box-seam"></i> {{ __('store.items_n', ['count' => $order->items_count]) }} ·
                                        <i class="bi bi-{{ $order->delivery_type === 'pickup' ? 'shop' : 'truck' }}"></i> {{ __('orders.delivery_'.$order->delivery_type) }}
                                    </div>
                                    <div class="fw-bold text-navy">{{ number_format((float) $order->total, 2) }} {{ __('admin.currency') }}</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} oc-go"></i>
                        </a>
                    @endforeach
                </div>
                <div class="mt-3 d-flex justify-content-center">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
