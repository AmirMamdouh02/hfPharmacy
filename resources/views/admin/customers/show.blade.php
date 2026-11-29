@extends('admin.layouts.app')

@section('title', $customer->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.customers.index') }}">{{ __('customers.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $customer->name }}</li>
@endsection

@section('actions')
    <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" class="d-inline"
          onsubmit="return confirm(@js(__($customer->is_active ? 'customers.confirm_block' : 'customers.confirm_unblock', ['name' => $customer->name])))">
        @csrf @method('PATCH')
        @if ($customer->is_active)
            <button class="btn btn-outline-danger"><i class="bi bi-slash-circle"></i> {{ __('customers.block') }}</button>
        @else
            <button class="btn btn-success"><i class="bi bi-check-circle"></i> {{ __('customers.unblock') }}</button>
        @endif
    </form>
@endsection

@php
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
    $phone = $customer->phone;
@endphp

@section('content')
<div class="row">

    {{-- ========== Profile ========== --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center pt-4">
                <span class="avatar-circle avatar-lg mx-auto mb-2">{{ mb_substr($customer->name, 0, 1) }}</span>
                <h5 class="text-navy fw-bold mb-0">{{ $customer->name }}</h5>
                <div class="small text-muted">{{ __('customers.joined') }} {{ $customer->created_at->translatedFormat('d M Y') }}</div>
                @unless ($customer->is_active)
                    <span class="badge bg-danger mt-2">{{ __('customers.blocked_label') }}</span>
                @endunless

                <div class="d-flex justify-content-center gap-2 mt-3">
                    @if ($phone)
                        <a href="tel:{{ $phone }}" class="btn btn-sm btn-light"><i class="bi bi-telephone"></i> <bdi>{{ $phone }}</bdi></a>
                        <a href="https://wa.me/{{ str_starts_with($phone, '0') ? '2'.$phone : $phone }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i></a>
                    @endif
                </div>
                <div class="small mt-2"><a href="mailto:{{ $customer->email }}"><bdi>{{ $customer->email }}</bdi></a></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-stars me-1 text-primary"></i> {{ __('loyalty.points') }}</h5>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <span class="fs-3 fw-bold text-navy">{{ number_format($customer->points) }}</span>
                    <span class="text-muted small">= {{ number_format(\App\Services\Loyalty::valueOf($customer->points), 2) }} {{ __('admin.currency') }}</span>
                </div>
                <form method="POST" action="{{ route('admin.customers.points', $customer) }}" class="row g-2">
                    @csrf
                    <div class="col-5"><input type="number" name="points" class="form-control form-control-sm" dir="ltr" placeholder="+50 / -20" required></div>
                    <div class="col-7"><input type="text" name="note" maxlength="150" class="form-control form-control-sm" placeholder="{{ __('loyalty.adjust_note') }}" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-pencil"></i> {{ __('loyalty.adjust') }}</button></div>
                </form>
                @error('points')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-graph-up me-1 text-primary"></i> {{ __('coupons.stats') }}</h5>
                <div class="coupon-stats">
                    <div><span>{{ __('admin.orders') }}</span><strong>{{ $stats['orders'] }}</strong></div>
                    <div><span>{{ __('customers.spent') }}</span><strong class="text-success">{{ $money($stats['spent']) }}</strong></div>
                    <div><span>{{ __('customers.avg_order') }}</span><strong>{{ $money($stats['avg']) }}</strong></div>
                    <div><span>{{ __('customers.cancelled_orders') }}</span><strong class="{{ $stats['cancelled'] ? 'text-danger' : '' }}">{{ $stats['cancelled'] }}</strong></div>
                    <div><span>{{ __('customers.coupon_orders') }}</span><strong>{{ $stats['coupons'] }}</strong></div>
                    <div><span>{{ __('customers.last_order') }}</span><strong>{{ $stats['last_order'] ? \Illuminate\Support\Carbon::parse($stats['last_order'])->diffForHumans() : '—' }}</strong></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-geo-alt me-1 text-primary"></i> {{ __('customers.addresses') }}</h5>
                @forelse ($customer->addresses as $address)
                    <div class="address-item">
                        <div class="fw-semibold">
                            {{ $address->label ?: __('orders.address') }}
                            @if ($address->is_default)<span class="badge bg-primary-subtle text-primary">{{ __('customers.default') }}</span>@endif
                        </div>
                        <div class="small text-muted">{{ $address->toLine() }}</div>
                        <div class="small"><bdi>{{ $address->phone }}</bdi> · {{ $address->recipient_name }}</div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">{{ __('customers.no_addresses') }}</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ========== Activity ========== --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-bag me-1 text-primary"></i> {{ __('admin.orders') }} <span>| {{ __('customers.latest', ['count' => $orders->count()]) }}</span></h5>
                @if ($orders->isEmpty())
                    <p class="text-muted mb-0">{{ __('customers.no_orders') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle products-table mb-0">
                            <thead><tr><th>{{ __('orders.number') }}</th><th>{{ __('orders.date') }}</th><th>{{ __('admin.branch') }}</th><th>{{ __('orders.items') }}</th><th>{{ __('admin.total') }}</th><th>{{ __('admin.status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($orders as $o)
                                    <tr>
                                        <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-bold"><bdi>{{ $o->number }}</bdi></a></td>
                                        <td class="small text-nowrap">{{ $o->created_at->translatedFormat('d M Y') }}</td>
                                        <td class="small">{{ $o->branch->name }}</td>
                                        <td>{{ $o->items_count }}</td>
                                        <td class="text-nowrap">{{ $money($o->total) }}</td>
                                        <td><span class="badge bg-{{ $o->statusColor() }}">{{ __('admin.status_'.$o->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-arrow-repeat me-1 text-primary"></i> {{ __('customers.frequent_products') }}</h5>
                        @forelse ($topProducts as $p)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                <span class="fw-semibold">{{ $p->product_name }}</span>
                                <span class="text-muted">{{ __('customers.bought_times', ['times' => $p->times, 'qty' => $p->qty]) }}</span>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">—</p>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-file-earmark-medical me-1 text-primary"></i> {{ __('admin.prescriptions') }}</h5>
                        @forelse ($prescriptions as $rx)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                <a href="{{ route('admin.prescriptions.show', $rx) }}" class="fw-bold"><bdi>{{ $rx->code }}</bdi></a>
                                <span class="text-muted">{{ $rx->created_at->translatedFormat('d M') }}</span>
                                <span class="badge bg-{{ $rx->statusColor() }}">{{ __('prescriptions.status_'.$rx->status) }}</span>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">—</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
