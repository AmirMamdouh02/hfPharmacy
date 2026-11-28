@extends('admin.layouts.app')

@use('App\Models\Coupon')

@section('title', __('coupons.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('coupons.title') }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('coupons.add') }}</a>
@endsection

@php
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
    $tab = fn (?string $s) => route('admin.coupons.index', array_filter(['state' => $s, 'q' => $q]));
@endphp

@section('content')
<div class="coupons-page">

    {{-- Totals --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['uses', 'bi-receipt', 'primary', number_format($totals['uses'])],
            ['discount', 'bi-tag', 'danger', $money($totals['discount'])],
            ['revenue', 'bi-cash-coin', 'success', $money($totals['revenue'])],
        ] as [$key, $icon, $color, $value])
            <div class="col-md-4">
                <div class="stat-pill card h-100 mb-0">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="stat-icon text-{{ $color }} bg-{{ $color }}-subtle"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="stat-value">{{ $value }}</div>
                            <div class="stat-label">{{ __('coupons.total_'.$key) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- State tabs + search --}}
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <div class="status-tabs">
            <a href="{{ $tab(null) }}" class="status-tab {{ $state ? '' : 'active' }}">{{ __('products.all') }} <span class="count">{{ $counts->sum() }}</span></a>
            @foreach (Coupon::STATES as $s)
                <a href="{{ $tab($s) }}" class="status-tab {{ $state === $s ? 'active' : '' }}">{{ __('coupons.state_'.$s) }} <span class="count">{{ $counts[$s] ?? 0 }}</span></a>
            @endforeach
        </div>
        <form method="GET" class="d-flex gap-2">
            @if ($state)<input type="hidden" name="state" value="{{ $state }}">@endif
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" name="q" value="{{ $q }}" class="form-control" dir="ltr" placeholder="{{ __('coupons.search') }}">
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <div class="table-responsive">
                <table class="table align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('coupons.fields.code') }}</th>
                            <th>{{ __('coupons.discount') }}</th>
                            <th>{{ __('coupons.conditions') }}</th>
                            <th>{{ __('coupons.validity') }}</th>
                            <th>{{ __('coupons.usage') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th class="text-end">{{ __('products.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($coupons as $coupon)
                            @php
                                $st = $coupon->state();
                                $pct = $coupon->usage_limit ? min(100, round($coupon->uses / $coupon->usage_limit * 100)) : null;
                            @endphp
                            <tr>
                                <td>
                                    <span class="coupon-code" title="{{ __('coupons.copy') }}" data-copy="{{ $coupon->code }}">{{ $coupon->code }} <i class="bi bi-copy"></i></span>
                                </td>
                                <td class="fw-semibold text-navy">{{ $coupon->summary() }}</td>
                                <td class="small text-muted">
                                    @if ((float) $coupon->min_order_total > 0)
                                        <div>{{ __('coupons.min_short', ['amount' => $money($coupon->min_order_total)]) }}</div>
                                    @endif
                                    @if ($coupon->per_user_limit)
                                        <div>{{ __('coupons.per_user_short', ['count' => $coupon->per_user_limit]) }}</div>
                                    @endif
                                </td>
                                <td class="small text-nowrap">
                                    @if ($coupon->starts_at)<div>{{ __('coupons.from') }} {{ $coupon->starts_at->translatedFormat('d M Y') }}</div>@endif
                                    @if ($coupon->expires_at)
                                        <div class="{{ $st === 'active' && $coupon->expires_at->lt(now()->addDays(3)) ? 'text-danger fw-semibold' : '' }}">
                                            {{ __('coupons.until') }} {{ $coupon->expires_at->translatedFormat('d M Y') }}
                                        </div>
                                    @else
                                        <div class="text-muted">{{ __('coupons.no_expiry') }}</div>
                                    @endif
                                </td>
                                <td style="min-width: 140px">
                                    <div class="small"><span class="fw-semibold">{{ $coupon->uses }}</span>{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</div>
                                    @if ($pct !== null)
                                        <div class="progress mt-1" style="height: 5px"><div class="progress-bar bg-{{ $pct >= 90 ? 'danger' : 'primary' }}" style="width: {{ $pct }}%"></div></div>
                                    @endif
                                    @if ($coupon->discount_total > 0)
                                        <div class="small text-muted">− {{ $money($coupon->discount_total) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}" class="d-flex align-items-center gap-2">
                                        @csrf @method('PATCH')
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" @checked($coupon->is_active) onchange="this.form.submit()" title="{{ __('products.toggle') }}">
                                        </div>
                                        <span class="badge bg-{{ Coupon::STATE_COLORS[$st] }}">{{ __('coupons.state_'.$st) }}</span>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-primary" title="{{ __('products.edit') }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="d-inline"
                                          onsubmit="return confirm(@js(__('catalog.confirm_delete', ['name' => $coupon->code])))">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="{{ __('products.delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted"><i class="bi bi-ticket-perforated fs-1 d-block mb-2"></i>{{ __('coupons.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const copied = @json(__('coupons.copied'));
    document.querySelectorAll('[data-copy]').forEach(el => el.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(el.dataset.copy);
            const old = el.innerHTML;
            el.innerHTML = '<i class="bi bi-check2"></i> ' + copied;
            setTimeout(() => el.innerHTML = old, 1200);
        } catch (e) {}
    }));
</script>
@endpush
