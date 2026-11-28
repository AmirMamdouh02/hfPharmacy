@extends('admin.layouts.app')

@section('title', __('orders.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('orders.title') }}</li>
@endsection

@use('App\Models\Order')

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $sel = fn (string $key, string $value) => (string) ($filters[$key] ?? '') === $value;
    $tabUrl = fn (?string $status) => route('admin.orders.index', array_filter(array_merge($filters, ['status' => $status, 'page' => null]), fn ($v) => $v !== null && $v !== ''));
    $currentStatus = $filters['status'] ?? null;
    $isAdmin = auth()->user()->isAdmin();
@endphp

@section('content')
<div class="orders-page">

    @unless ($isAdmin)
        <div class="alert alert-info d-flex align-items-center gap-2 py-2">
            <i class="bi bi-shop"></i>
            {{ __('orders.branch_scope', ['branch' => auth()->user()->branch?->name ?? '—']) }}
        </div>
    @endunless

    {{-- Status tabs --}}
    <div class="status-tabs mb-3">
        <a href="{{ $tabUrl(null) }}" class="status-tab {{ $currentStatus ? '' : 'active' }}">
            {{ __('products.all') }} <span class="count">{{ $statusCounts->sum() }}</span>
        </a>
        @foreach (Order::STATUSES as $status)
            <a href="{{ $tabUrl($status) }}" class="status-tab tab-{{ Order::STATUS_COLORS[$status] }} {{ $currentStatus === $status ? 'active' : '' }}">
                <i class="bi {{ Order::STATUS_ICONS[$status] }}"></i>
                {{ __('admin.status_'.$status) }}
                <span class="count">{{ $statusCounts[$status] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card">
        <div class="card-body pt-3">
            <form method="GET" class="row g-2 align-items-end">
                @if ($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted mb-1">{{ __('admin.search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('orders.search_placeholder') }}">
                    </div>
                </div>
                @if ($isAdmin)
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label small text-muted mb-1">{{ __('admin.branch') }}</label>
                        <select name="branch_id" class="form-select">
                            <option value="">{{ __('admin.all_branches') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($sel('branch_id', (string) $branch->id))>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('orders.payment') }}</label>
                    <select name="payment_status" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        @foreach (['unpaid', 'paid', 'refunded'] as $ps)
                            <option value="{{ $ps }}" @selected($sel('payment_status', $ps))>{{ __('orders.payment_status_'.$ps) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-1 col-md-4 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('orders.delivery') }}</label>
                    <select name="delivery_type" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        @foreach (['delivery', 'pickup'] as $dt)
                            <option value="{{ $dt }}" @selected($sel('delivery_type', $dt))>{{ __('orders.delivery_'.$dt) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-1 col-md-4 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('orders.from') }}</label>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control" dir="ltr">
                </div>
                <div class="col-lg-1 col-md-4 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('orders.to') }}</label>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control" dir="ltr">
                </div>
                <div class="col-lg-2 col-md-4 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('products.filter') }}</button>
                    @if (array_filter($filters, fn ($v) => $v !== null && $v !== ''))
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary" title="{{ __('products.clear') }}"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card">
        <div class="card-body pt-3">
            <div class="text-muted small mb-2">
                {{ __('orders.showing', ['from' => $orders->firstItem() ?? 0, 'to' => $orders->lastItem() ?? 0, 'total' => $orders->total()]) }}
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('orders.number') }}</th>
                            <th>{{ __('orders.date') }}</th>
                            <th>{{ __('admin.customer') }}</th>
                            @if ($isAdmin)<th>{{ __('admin.branch') }}</th>@endif
                            <th>{{ __('orders.items') }}</th>
                            <th>{{ __('admin.total') }}</th>
                            <th>{{ __('orders.payment') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr class="clickable-row" data-href="{{ route('admin.orders.show', $order) }}">
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold"><bdi>{{ $order->number }}</bdi></a>
                                    @if ($order->delivery_type === 'pickup')
                                        <span class="badge bg-light text-dark border ms-1" title="{{ __('orders.delivery_pickup') }}"><i class="bi bi-shop"></i></span>
                                    @endif
                                </td>
                                <td class="small text-nowrap">
                                    {{ $order->created_at->translatedFormat('d M Y') }}
                                    <div class="text-muted">{{ $order->created_at->format('H:i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-navy">{{ $order->customer_name }}</div>
                                    <div class="small text-muted"><bdi>{{ $order->customer_phone }}</bdi></div>
                                </td>
                                @if ($isAdmin)<td class="small">{{ $order->branch->name }}</td>@endif
                                <td class="text-muted">{{ $order->items_count }}</td>
                                <td class="fw-semibold text-nowrap">{{ $money($order->total) }}</td>
                                <td class="small text-nowrap">
                                    {{ __('orders.method_'.$order->payment_method) }}
                                    <div><span class="badge bg-{{ ['paid' => 'success', 'unpaid' => 'secondary', 'refunded' => 'dark'][$order->payment_status] }}-subtle text-{{ ['paid' => 'success', 'unpaid' => 'secondary', 'refunded' => 'dark'][$order->payment_status] }}">{{ __('orders.payment_status_'.$order->payment_status) }}</span></div>
                                </td>
                                <td><span class="badge bg-{{ $order->statusColor() }}">{{ __('admin.status_'.$order->status) }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2"></i>{{ __('orders.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // الضغط على أي مكان في الصف يفتح الطلب
    document.querySelectorAll('.clickable-row').forEach(row => row.addEventListener('click', (e) => {
        if (!e.target.closest('a, button, form')) window.location = row.dataset.href;
    }));
</script>
@endpush
