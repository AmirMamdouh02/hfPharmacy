@extends('admin.layouts.app')

@section('title', __('customers.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('customers.title') }}</li>
@endsection

@php
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
@endphp

@section('content')
<div class="customers-page">

    <div class="row g-3 mb-3">
        @foreach ([
            ['total', 'bi-people', 'primary', route('admin.customers.index')],
            ['new_month', 'bi-person-plus', 'success', route('admin.customers.index', ['sort' => 'newest'])],
            ['with_orders', 'bi-bag-check', 'info', route('admin.customers.index', ['sort' => 'orders'])],
            ['blocked', 'bi-slash-circle', 'danger', route('admin.customers.index', ['status' => 'blocked'])],
        ] as [$key, $icon, $color, $url])
            <div class="col-6 col-xl-3">
                <a href="{{ $url }}" class="stat-pill card h-100 mb-0">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="stat-icon text-{{ $color }} bg-{{ $color }}-subtle"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="stat-value">{{ number_format($counts[$key]) }}</div>
                            <div class="stat-label">{{ __('customers.count_'.$key) }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small text-muted mb-1">{{ __('admin.search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('customers.search_placeholder') }}">
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('admin.status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('customers.active') }}</option>
                        <option value="blocked" @selected(($filters['status'] ?? '') === 'blocked')>{{ __('customers.blocked_label') }}</option>
                    </select>
                </div>
                <div class="col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('customers.sort') }}</label>
                    <select name="sort" class="form-select">
                        @foreach (['newest', 'orders', 'spent', 'last_order'] as $s)
                            <option value="{{ $s }}" @selected($filters['sort'] === $s)>{{ __('customers.sort_'.$s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('products.filter') }}</button>
                    @if (($filters['q'] ?? '') || ($filters['status'] ?? ''))
                        <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <div class="text-muted small mb-2">{{ __('customers.showing', ['from' => $customers->firstItem() ?? 0, 'to' => $customers->lastItem() ?? 0, 'total' => $customers->total()]) }}</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('admin.customer') }}</th>
                            <th>{{ __('customers.contact') }}</th>
                            <th>{{ __('admin.orders') }}</th>
                            <th>{{ __('customers.spent') }}</th>
                            <th>{{ __('customers.last_order') }}</th>
                            <th>{{ __('customers.joined') }}</th>
                            <th>{{ __('admin.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $c)
                            <tr class="clickable-row" data-href="{{ route('admin.customers.show', $c) }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle">{{ mb_substr($c->name, 0, 1) }}</span>
                                        <a href="{{ route('admin.customers.show', $c) }}" class="fw-semibold text-navy">{{ $c->name }}</a>
                                    </div>
                                </td>
                                <td class="small">
                                    <div><bdi>{{ $c->phone }}</bdi></div>
                                    <div class="text-muted"><bdi>{{ $c->email }}</bdi></div>
                                </td>
                                <td class="fw-semibold">{{ $c->orders_count }}</td>
                                <td class="text-nowrap">{{ $money($c->spent) }}</td>
                                <td class="small text-nowrap">{{ $c->last_order_at ? \Illuminate\Support\Carbon::parse($c->last_order_at)->diffForHumans() : '—' }}</td>
                                <td class="small text-nowrap text-muted">{{ $c->created_at->translatedFormat('d M Y') }}</td>
                                <td>
                                    <span class="badge bg-{{ $c->is_active ? 'success' : 'danger' }}">{{ __($c->is_active ? 'customers.active' : 'customers.blocked_label') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted"><i class="bi bi-people fs-1 d-block mb-2"></i>{{ __('customers.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $customers->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.clickable-row').forEach(row => row.addEventListener('click', (e) => {
        if (!e.target.closest('a, button, form')) window.location = row.dataset.href;
    }));
</script>
@endpush
