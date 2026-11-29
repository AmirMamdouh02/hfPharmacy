@extends('admin.layouts.app')

@use('App\Models\Order')

@section('title', __('orders.order').' '.$order->number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}">{{ __('orders.title') }}</a></li>
    <li class="breadcrumb-item active"><bdi>{{ $order->number }}</bdi></li>
@endsection

@section('actions')
    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-printer"></i> {{ __('orders.print_invoice') }}</a>
    <div class="btn-group">
        <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-receipt"></i> {{ __('orders.print_receipt') }}</a>
        <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-label="58mm"></button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('admin.orders.receipt', [$order, 'w' => 80]) }}" target="_blank">80 mm</a></li>
            <li><a class="dropdown-item" href="{{ route('admin.orders.receipt', [$order, 'w' => 58]) }}" target="_blank">58 mm</a></li>
        </ul>
    </div>
@endsection

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $flow = $order->delivery_type === 'pickup'
        ? ['pending', 'confirmed', 'processing', 'delivered']
        : ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
    $currentIndex = array_search($order->status, $flow, true);
    $ended = in_array($order->status, ['cancelled', 'returned'], true);
    $phone = preg_replace('/\D/', '', $order->customer_phone);
    $waPhone = str_starts_with($phone, '0') ? '2'.$phone : $phone; // مصر: 01xxxxxxxxx -> 201xxxxxxxxx
@endphp

@section('content')
<div class="order-page">

    {{-- Progress --}}
    <div class="card">
        <div class="card-body py-4">
            @if ($ended)
                <div class="alert alert-{{ $order->statusColor() }} mb-0 d-flex align-items-center gap-2">
                    <i class="bi {{ Order::STATUS_ICONS[$order->status] }} fs-4"></i>
                    <div>
                        <div class="fw-bold">{{ __('orders.ended_'.$order->status) }}</div>
                        @if ($order->statusHistory->first()?->note)
                            <div class="small">{{ $order->statusHistory->first()->note }}</div>
                        @endif
                    </div>
                </div>
            @else
                <div class="order-steps">
                    @foreach ($flow as $i => $step)
                        <div class="order-step {{ $i < $currentIndex ? 'done' : '' }} {{ $i === $currentIndex ? 'current' : '' }}">
                            <span class="dot"><i class="bi {{ $i < $currentIndex ? 'bi-check-lg' : Order::STATUS_ICONS[$step] }}"></i></span>
                            <span class="label">{{ __('admin.status_'.$step) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="row">
        {{-- ========== Main ========== --}}
        <div class="col-lg-8">

            {{-- Items --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-bag me-1 text-primary"></i> {{ __('orders.items') }} <span>| {{ $order->items->sum('quantity') }} {{ __('orders.pieces') }}</span></h5>
                    <div class="table-responsive">
                        <table class="table align-middle products-table mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('products.product') }}</th>
                                    <th>{{ __('products.fields.price') }}</th>
                                    <th>{{ __('orders.qty') }}</th>
                                    <th>{{ __('admin.total') }}</th>
                                    @if ($order->status === 'pending')<th>{{ __('orders.branch_stock') }}</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    @php $available = $item->product_id ? ($stock[$item->product_id] ?? 0) : null; @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($item->product?->image_url)
                                                    <img src="{{ $item->product->image_url }}" class="product-thumb-img" alt="">
                                                @else
                                                    <span class="product-thumb"><i class="bi {{ $item->product?->category?->icon ?? 'bi-capsule' }}"></i></span>
                                                @endif
                                                <div>
                                                    <div class="fw-semibold text-navy">{{ $item->product?->name ?? $item->product_name }}</div>
                                                    <div class="small text-muted">
                                                        @if ($item->product)
                                                            <bdi>{{ $item->product->sku }}</bdi>
                                                            @if ($item->product->requires_prescription)<span class="badge bg-info-subtle text-info ms-1">Rx</span>@endif
                                                            @if ($item->product->trashed())<span class="badge bg-secondary-subtle text-secondary ms-1">{{ __('orders.product_deleted') }}</span>@endif
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-nowrap">{{ $money($item->unit_price) }}</td>
                                        <td>× {{ $item->quantity }}</td>
                                        <td class="fw-semibold text-nowrap">{{ $money($item->total) }}</td>
                                        @if ($order->status === 'pending')
                                            <td>
                                                @if ($available === null)
                                                    —
                                                @elseif ($available >= $item->quantity)
                                                    <span class="badge bg-success-subtle text-success">{{ __('orders.available', ['qty' => $available]) }}</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger">{{ __('orders.not_enough', ['qty' => $available]) }}</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Totals --}}
                    <div class="order-totals ms-auto mt-3">
                        <div class="d-flex justify-content-between"><span>{{ __('orders.subtotal') }}</span><span>{{ $money($order->subtotal) }}</span></div>
                        @if ((float) $order->discount > 0)
                            <div class="d-flex justify-content-between text-success">
                                <span>{{ __('orders.discount') }} @if ($order->coupon)<span class="badge bg-success-subtle text-success"><bdi>{{ $order->coupon->code }}</bdi></span>@endif</span>
                                <span>− {{ $money($order->discount) }}</span>
                            </div>
                        @endif
                        @if ((float) $order->points_discount > 0)
                            <div class="d-flex justify-content-between text-success"><span><i class="bi bi-stars"></i> {{ __('loyalty.points_discount') }} ({{ number_format($order->points_used) }})</span><span>− {{ $money($order->points_discount) }}</span></div>
                        @endif
                        <div class="d-flex justify-content-between"><span>{{ __('orders.delivery_fee') }}</span><span>{{ (float) $order->delivery_fee > 0 ? $money($order->delivery_fee) : __('orders.free') }}</span></div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold fs-5 text-navy"><span>{{ __('admin.total') }}</span><span>{{ $money($order->total) }}</span></div>
                        @if ($order->points_earned > 0)<div class="small text-muted text-end mt-1"><i class="bi bi-gift"></i> {{ __('loyalty.admin_earned', ['points' => number_format($order->points_earned)]) }}</div>@endif
                    </div>
                </div>
            </div>

            @if ($order->notes)
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-chat-left-text me-1 text-primary"></i> {{ __('orders.customer_notes') }}</h5>
                        <p class="mb-0">{{ $order->notes }}</p>
                    </div>
                </div>
            @endif

            {{-- Timeline --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-clock-history me-1 text-primary"></i> {{ __('orders.history') }}</h5>
                    <ul class="order-timeline">
                        @foreach ($order->statusHistory as $h)
                            <li>
                                <span class="t-dot bg-{{ Order::STATUS_COLORS[$h->status] ?? 'secondary' }}"><i class="bi {{ Order::STATUS_ICONS[$h->status] ?? 'bi-circle' }}"></i></span>
                                <div>
                                    <div class="fw-semibold">{{ __('admin.status_'.$h->status) }}</div>
                                    <div class="small text-muted">
                                        {{ $h->created_at?->translatedFormat('d M Y – H:i') }}
                                        · {{ $h->changedBy?->name ?? __('orders.system') }}
                                    </div>
                                    @if ($h->note)<div class="small mt-1 t-note">{{ $h->note }}</div>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- ========== Side ========== --}}
        <div class="col-lg-4">

            {{-- Update status --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-arrow-repeat me-1 text-primary"></i> {{ __('orders.update_status') }}</h5>
                    <div class="mb-3">
                        {{ __('orders.current_status') }}:
                        <span class="badge bg-{{ $order->statusColor() }} fs-6">{{ __('admin.status_'.$order->status) }}</span>
                    </div>

                    @if (empty($nextStatuses))
                        <p class="text-muted small mb-0">{{ __('orders.final_status') }}</p>
                    @else
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" id="status-form">
                            @csrf @method('PATCH')
                            <div class="mb-2">
                                <label class="form-label small" for="note">{{ __('orders.note') }}</label>
                                <textarea name="note" id="note" rows="2" class="form-control" placeholder="{{ __('orders.note_placeholder') }}">{{ old('note') }}</textarea>
                            </div>
                            <div class="d-grid gap-2">
                                @foreach ($nextStatuses as $next)
                                    @php $danger = in_array($next, ['cancelled', 'returned'], true); @endphp
                                    <button type="submit" name="status" value="{{ $next }}"
                                            class="btn btn-{{ $danger ? 'outline-danger' : Order::STATUS_COLORS[$next] }}"
                                            @if ($danger) onclick="return confirm(@js(__('orders.confirm_'.$next)))" @endif>
                                        <i class="bi {{ Order::STATUS_ICONS[$next] }}"></i> {{ __('orders.action_'.$next) }}
                                    </button>
                                @endforeach
                            </div>
                            @if (in_array('confirmed', $nextStatuses, true))
                                <div class="form-text mt-2"><i class="bi bi-info-circle"></i> {{ __('orders.confirm_hint') }}</div>
                            @endif
                        </form>
                    @endif
                </div>
            </div>

            {{-- المندوب --}}
            @if ($order->delivery_type === 'delivery' && ! in_array($order->status, ['cancelled', 'returned'], true))
                @php $couriers = \App\Models\User::where('role', 'courier')->where('is_active', true)->where('branch_id', $order->branch_id)->orderBy('name')->get(); @endphp
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-scooter me-1 text-primary"></i> {{ __('admin.role_courier') }}</h5>
                        @if ($couriers->isEmpty())
                            <p class="small text-muted mb-0">{{ __('courier.none_in_branch') }}</p>
                        @else
                            <form method="POST" action="{{ route('admin.orders.courier', $order) }}" class="d-flex gap-2">
                                @csrf @method('PATCH')
                                <select name="courier_id" class="form-select form-select-sm" @disabled($order->status === 'delivered')>
                                    <option value="">{{ __('courier.not_assigned') }}</option>
                                    @foreach ($couriers as $c)
                                        <option value="{{ $c->id }}" @selected($order->courier_id === $c->id)>{{ $c->name }} · {{ $c->deliveries()->whereIn('status', ['processing', 'shipped'])->count() }}</option>
                                    @endforeach
                                </select>
                                @if ($order->status !== 'delivered')<button class="btn btn-sm btn-primary text-nowrap">{{ __('courier.assign') }}</button>@endif
                            </form>
                            @error('courier_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @endif
                    </div>
                </div>
            @endif

            {{-- Customer --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person me-1 text-primary"></i> {{ __('admin.customer') }}</h5>
                    <div class="fw-semibold text-navy">{{ $order->customer_name }}</div>
                    @if ($order->user?->email)<div class="small text-muted"><bdi>{{ $order->user->email }}</bdi></div>@endif
                    <div class="d-flex gap-2 mt-2">
                        <a href="tel:{{ $phone }}" class="btn btn-sm btn-light"><i class="bi bi-telephone"></i> <bdi>{{ $order->customer_phone }}</bdi></a>
                        <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i></a>
                    </div>
                    @if ($order->user)
                        <div class="small text-muted mt-2">{{ __('orders.customer_orders', ['count' => $order->user->orders()->count()]) }}</div>
                    @endif
                </div>
            </div>

            {{-- Delivery --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-{{ $order->delivery_type === 'pickup' ? 'shop' : 'truck' }} me-1 text-primary"></i> {{ __('orders.delivery_'.$order->delivery_type) }}</h5>
                    <div class="small"><span class="text-muted">{{ __('admin.branch') }}:</span> {{ $order->branch->name }}</div>
                    @if ($order->delivery_zone_name)
                        <div class="small mt-1"><span class="text-muted">{{ __('checkout.zone') }}:</span> {{ $order->deliveryZone?->name ?? $order->delivery_zone_name }}</div>
                    @endif
                    @if ($order->shipping_address)
                        <div class="small mt-1"><span class="text-muted">{{ __('orders.address') }}:</span> {{ $order->shipping_address }}</div>
                    @endif
                    @if ($order->delivered_at)
                        <div class="small mt-1"><span class="text-muted">{{ __('orders.delivered_at') }}:</span> {{ $order->delivered_at->translatedFormat('d M Y – H:i') }}</div>
                    @endif
                </div>
            </div>

            {{-- Payment --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-credit-card me-1 text-primary"></i> {{ __('orders.payment') }}</h5>
                    <div class="d-flex justify-content-between">
                        <span>{{ __('orders.method_'.$order->payment_method) }}</span>
                        <span class="badge bg-{{ \App\Models\Order::PAYMENT_STATUS_COLORS[$order->payment_status] }}">{{ __('orders.payment_status_'.$order->payment_status) }}</span>
                    </div>
                    <div class="small text-muted mt-1">{{ __('orders.created_at') }}: {{ $order->created_at->translatedFormat('d M Y – H:i') }}</div>

                    @if ($order->awaitingOnlinePayment())
                        <div class="alert alert-warning small py-2 mt-3 mb-0"><i class="bi bi-hourglass-split"></i> {{ __('payments.awaiting_admin') }}</div>
                    @endif

                    @if ($order->payment_status === 'refund_pending')
                        <div class="alert alert-danger small py-2 mt-3 mb-2"><i class="bi bi-exclamation-triangle"></i> {{ __('payments.refund_due') }}</div>
                        @if (auth()->user()->isAdmin() && ($paid = $order->payments->firstWhere('status', 'paid')))
                            <form method="POST" action="{{ route('admin.orders.refund', $order) }}" onsubmit="return confirm(@js(__('payments.refund_confirm', ['amount' => number_format((float) $paid->amount, 2).' '.__('admin.currency')])))">
                                @csrf
                                <button class="btn btn-danger btn-sm w-100"><i class="bi bi-arrow-counterclockwise"></i> {{ __('payments.refund') }}</button>
                            </form>
                        @endif
                    @endif

                    @if ($order->payments->isNotEmpty())
                        <div class="small fw-bold text-navy mt-3 mb-1">{{ __('payments.attempts') }}</div>
                        @foreach ($order->payments as $p)
                            <div class="d-flex justify-content-between align-items-start small py-1 border-top">
                                <div class="min-w-0">
                                    <div><bdi class="text-muted">{{ $p->reference }}</bdi></div>
                                    @if ($p->method_detail)<div>{{ $p->method_detail }}</div>@endif
                                    @if ($p->transaction_id)<div class="text-muted">{{ __('payments.transaction') }}: <bdi>{{ $p->transaction_id }}</bdi></div>@endif
                                    @if ($p->failure_reason)<div class="text-danger">{{ $p->failure_reason }}</div>@endif
                                </div>
                                <div class="text-end text-nowrap">
                                    <span class="badge bg-{{ \App\Models\Payment::STATUS_COLORS[$p->status] }}">{{ __('payments.status_'.$p->status) }}</span>
                                    <div class="text-muted">{{ ($p->paid_at ?? $p->updated_at)->translatedFormat('d M – H:i') }}</div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            @if ($order->prescription)
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-file-earmark-medical me-1 text-primary"></i> {{ __('admin.prescriptions') }}</h5>
                        <div class="small">
                            <a href="{{ route('admin.prescriptions.show', $order->prescription) }}" class="fw-bold"><bdi>{{ $order->prescription->code }}</bdi></a>
                            · {{ __('prescriptions.status_'.$order->prescription->status) }}
                            <a href="{{ route('admin.prescriptions.image', $order->prescription) }}" target="_blank" class="ms-1" title="{{ __('prescriptions.open_full') }}"><i class="bi bi-image"></i></a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
