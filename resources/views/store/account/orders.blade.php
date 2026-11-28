@extends('store.layouts.app')

@section('title', __('account.my_orders'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <h1 class="page-title mb-3">{{ __('account.my_orders') }}</h1>

            @if ($orders->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-bag"></i>
                    <h5>{{ __('account.no_orders') }}</h5>
                    <p class="text-muted">{{ __('account.no_orders_text') }}</p>
                    <a href="{{ route('store.shop') }}" class="btn btn-primary">{{ __('store.shop_now') }}</a>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($orders as $order)
                        <a href="{{ route('store.account.order', $order) }}" class="order-card">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-bold text-navy"><bdi>{{ $order->number }}</bdi></div>
                                    <div class="small text-muted">{{ $order->created_at->translatedFormat('d M Y – H:i') }} · {{ $order->branch->name }}</div>
                                </div>
                                <span class="badge bg-{{ $order->statusColor() }}">{{ __('account.status_'.$order->status) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-end mt-2">
                                <div class="small text-muted">
                                    {{ __('store.items_n', ['count' => $order->items_count]) }} ·
                                    {{ __('orders.delivery_'.$order->delivery_type) }}
                                </div>
                                <div class="fw-bold text-navy">{{ number_format((float) $order->total, 2) }} {{ __('admin.currency') }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
                <div class="mt-3">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
