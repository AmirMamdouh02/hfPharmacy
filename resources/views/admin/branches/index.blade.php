@extends('admin.layouts.app')

@section('title', __('branches.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('branches.title') }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.branches.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('branches.add') }}</a>
@endsection

@php
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
@endphp

@section('content')
<div class="row">
    @forelse ($branches as $branch)
        <div class="col-xl-4 col-md-6">
            <div class="card branch-card {{ $branch->is_active ? '' : 'inactive' }}">
                <div class="card-body pt-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="fw-bold text-navy mb-0">{{ $branch->name }}</h5>
                            <div class="small text-muted"><i class="bi bi-geo-alt"></i> {{ $branch->city }} — {{ $branch->address }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.branches.toggle', $branch) }}">
                            @csrf @method('PATCH')
                            <div class="form-check form-switch m-0" title="{{ __('products.toggle') }}">
                                <input class="form-check-input" type="checkbox" role="switch" @checked($branch->is_active) onchange="this.form.submit()">
                            </div>
                        </form>
                    </div>

                    <div class="branch-meta small mt-2">
                        @if ($branch->phone)<span><i class="bi bi-telephone"></i> <bdi>{{ $branch->phone }}</bdi></span>@endif
                        @if ($branch->working_hours)<span><i class="bi bi-clock"></i> <bdi>{{ $branch->working_hours }}</bdi></span>@endif
                        <span><i class="bi bi-truck"></i> {{ (float) $branch->delivery_fee > 0 ? $money($branch->delivery_fee) : __('orders.free') }}</span>
                    </div>

                    <div class="branch-stats mt-3">
                        <a href="{{ route('admin.orders.index', ['branch_id' => $branch->id]) }}">
                            <strong>{{ $branch->orders_month }}</strong><span>{{ __('branches.orders_month') }}</span>
                        </a>
                        <a href="{{ route('admin.orders.index', ['branch_id' => $branch->id, 'status' => 'pending']) }}">
                            <strong class="{{ $branch->pending_orders ? 'text-warning' : '' }}">{{ $branch->pending_orders }}</strong><span>{{ __('admin.status_pending') }}</span>
                        </a>
                        <div><strong class="text-success">{{ $money($branch->revenue_month) }}</strong><span>{{ __('branches.revenue_month') }}</span></div>
                        <div><strong class="{{ $branch->low_stock ? 'text-danger' : '' }}">{{ $branch->low_stock }}</strong><span>{{ __('admin.low_stock') }}</span></div>
                        <a href="{{ route('admin.staff.index', ['branch_id' => $branch->id]) }}">
                            <strong>{{ $branch->pharmacists_count }}</strong><span>{{ __('branches.pharmacists') }}</span>
                        </a>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-sm btn-outline-primary flex-grow-1"><i class="bi bi-pencil"></i> {{ __('branches.edit') }}</a>
                        @if ($branch->latitude && $branch->longitude)
                            <a href="https://www.google.com/maps?q={{ $branch->latitude }},{{ $branch->longitude }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="{{ __('branches.map') }}"><i class="bi bi-map"></i></a>
                        @endif
                        <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" onsubmit="return confirm(@js(__('catalog.confirm_delete', ['name' => $branch->name])))">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="{{ __('products.delete') }}"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted">{{ __('branches.empty') }}</div></div></div>
    @endforelse
</div>
@endsection
