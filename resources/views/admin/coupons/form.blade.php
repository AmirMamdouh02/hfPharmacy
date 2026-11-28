@extends('admin.layouts.app')

@use('App\Models\Coupon')

@section('title', $coupon->exists ? __('coupons.edit').': '.$coupon->code : __('coupons.add'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.coupons.index') }}">{{ __('coupons.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $coupon->exists ? $coupon->code : __('coupons.add') }}</li>
@endsection

@php
    $f = fn (string $field, $default = null) => old($field, $coupon->{$field} ?? $default);
    $dt = fn (string $field) => old($field, $coupon->{$field}?->format('Y-m-d\TH:i'));
    $err = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
    $num = fn ($v) => $v === null ? null : rtrim(rtrim((string) $v, '0'), '.');
    $previewText = [
        'off' => __('coupons.pv_off'),
        'max' => __('coupons.max_short', ['amount' => ':amount']),
        'min' => __('coupons.min_short', ['amount' => ':amount']),
        'perUser' => __('coupons.per_user_short', ['count' => ':count']),
        'limit' => __('coupons.pv_limit'),
        'until' => __('coupons.until'),
        'from' => __('coupons.from'),
    ];
@endphp

@section('content')
<form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" novalidate id="coupon-form">
    @csrf
    @if ($coupon->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-lg-8">

            {{-- Code & discount --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-ticket-perforated me-1 text-primary"></i> {{ __('coupons.section_discount') }}</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="code">{{ __('coupons.fields.code') }} <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <input type="text" id="code" name="code" dir="ltr" class="form-control text-uppercase fw-bold {{ $err('code') }}" value="{{ $f('code') }}" maxlength="30" required>
                                <button type="button" class="btn btn-outline-secondary" id="gen-code" title="{{ __('coupons.generate') }}"><i class="bi bi-shuffle"></i></button>
                                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text">{{ __('coupons.code_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">{{ __('coupons.fields.type') }}</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="type" id="type-percent" value="percent" @checked($f('type') === 'percent')>
                                <label class="btn btn-outline-primary" for="type-percent"><i class="bi bi-percent"></i> {{ __('coupons.type_percent') }}</label>
                                <input type="radio" class="btn-check" name="type" id="type-fixed" value="fixed" @checked($f('type') === 'fixed')>
                                <label class="btn btn-outline-primary" for="type-fixed"><i class="bi bi-cash"></i> {{ __('coupons.type_fixed') }}</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="value">{{ __('coupons.fields.value') }} <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <input type="number" step="0.01" min="0" id="value" name="value" dir="ltr" class="form-control {{ $err('value') }}" value="{{ $num($f('value')) }}" required>
                                <span class="input-group-text" id="value-unit">%</span>
                                @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6" id="max-discount-group">
                            <label class="form-label" for="max_discount">{{ __('coupons.fields.max_discount') }}</label>
                            <div class="input-group has-validation">
                                <input type="number" step="0.01" min="0" id="max_discount" name="max_discount" dir="ltr" class="form-control {{ $err('max_discount') }}" value="{{ $num($f('max_discount')) }}" placeholder="{{ __('coupons.unlimited') }}">
                                <span class="input-group-text">{{ __('admin.currency') }}</span>
                                @error('max_discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Conditions --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-sliders me-1 text-primary"></i> {{ __('coupons.section_conditions') }}</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="min_order_total">{{ __('coupons.fields.min_order_total') }}</label>
                            <div class="input-group has-validation">
                                <input type="number" step="0.01" min="0" id="min_order_total" name="min_order_total" dir="ltr" class="form-control {{ $err('min_order_total') }}" value="{{ $num($f('min_order_total', 0)) }}">
                                <span class="input-group-text">{{ __('admin.currency') }}</span>
                                @error('min_order_total')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="usage_limit">{{ __('coupons.fields.usage_limit') }}</label>
                            <input type="number" min="1" id="usage_limit" name="usage_limit" dir="ltr" class="form-control {{ $err('usage_limit') }}" value="{{ $f('usage_limit') }}" placeholder="{{ __('coupons.unlimited') }}">
                            @error('usage_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="per_user_limit">{{ __('coupons.fields.per_user_limit') }}</label>
                            <input type="number" min="1" id="per_user_limit" name="per_user_limit" dir="ltr" class="form-control {{ $err('per_user_limit') }}" value="{{ $f('per_user_limit') }}" placeholder="{{ __('coupons.unlimited') }}">
                            @error('per_user_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="starts_at">{{ __('coupons.fields.starts_at') }}</label>
                            <input type="datetime-local" id="starts_at" name="starts_at" dir="ltr" class="form-control {{ $err('starts_at') }}" value="{{ $dt('starts_at') }}">
                            <div class="form-text">{{ __('coupons.starts_hint') }}</div>
                            @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="expires_at">{{ __('coupons.fields.expires_at') }}</label>
                            <input type="datetime-local" id="expires_at" name="expires_at" dir="ltr" class="form-control {{ $err('expires_at') }}" value="{{ $dt('expires_at') }}">
                            <div class="form-text">{{ __('coupons.expires_hint') }}</div>
                            @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            @if ($coupon->exists)
                {{-- Recent orders --}}
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-receipt me-1 text-primary"></i> {{ __('coupons.recent_orders') }}</h5>
                        @if ($recentOrders->isEmpty())
                            <p class="text-muted mb-0">{{ __('coupons.not_used_yet') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle products-table mb-0">
                                    <thead><tr><th>{{ __('orders.number') }}</th><th>{{ __('admin.customer') }}</th><th>{{ __('orders.discount') }}</th><th>{{ __('admin.total') }}</th><th>{{ __('admin.status') }}</th></tr></thead>
                                    <tbody>
                                        @foreach ($recentOrders as $o)
                                            <tr>
                                                <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-bold"><bdi>{{ $o->number }}</bdi></a></td>
                                                <td>{{ $o->customer_name }}</td>
                                                <td class="text-success">− {{ $money($o->discount) }}</td>
                                                <td>{{ $money($o->total) }}</td>
                                                <td><span class="badge bg-{{ $o->statusColor() }}">{{ __('admin.status_'.$o->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- ========== Side ========== --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-eye me-1 text-primary"></i> {{ __('coupons.preview') }}</h5>
                    <div class="coupon-ticket mb-3">
                        <div class="ticket-code" id="pv-code">{{ $f('code') ?: 'CODE' }}</div>
                        <div class="ticket-value" id="pv-value"></div>
                        <div class="ticket-terms" id="pv-terms"></div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked($f('is_active'))>
                        <label class="form-check-label" for="is_active">{{ __('coupons.fields.is_active') }}</label>
                    </div>

                    @if ($coupon->exists)
                        @php $st = $coupon->state(); @endphp
                        <div class="mb-3">{{ __('admin.status') }}: <span class="badge bg-{{ Coupon::STATE_COLORS[$st] }}">{{ __('coupons.state_'.$st) }}</span></div>
                    @endif

                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ $coupon->exists ? __('products.save_changes') : __('coupons.save') }}</button>
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-light w-100 mt-2">{{ __('products.cancel') }}</a>
                </div>
            </div>

            @if ($coupon->exists)
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-graph-up me-1 text-primary"></i> {{ __('coupons.stats') }}</h5>
                        <div class="coupon-stats">
                            <div><span>{{ __('coupons.usage') }}</span><strong>{{ $coupon->uses }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</strong></div>
                            <div><span>{{ __('coupons.unique_customers') }}</span><strong>{{ $uniqueCustomers }}</strong></div>
                            <div><span>{{ __('coupons.total_discount') }}</span><strong class="text-danger">{{ $money($coupon->discount_total) }}</strong></div>
                            <div><span>{{ __('coupons.total_revenue') }}</span><strong class="text-success">{{ $money($coupon->revenue_total) }}</strong></div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('coupon-form');
    const $ = (id) => document.getElementById(id);
    const currency = @json(__('admin.currency'));
    const t = @json($previewText);
    const n = (v) => Number(v).toLocaleString();

    // كود عشوائي: HF + 6 حروف/أرقام سهلة القراءة
    $('gen-code').addEventListener('click', () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let code = 'HF';
        for (let i = 0; i < 6; i++) code += chars[Math.floor(Math.random() * chars.length)];
        $('code').value = code;
        update();
    });

    const update = () => {
        const type = form.type.value;
        const isPct = type === 'percent';
        $('value-unit').textContent = isPct ? '%' : currency;
        $('max-discount-group').classList.toggle('d-none', !isPct);

        $('pv-code').textContent = ($('code').value || 'CODE').toUpperCase();
        const v = parseFloat($('value').value) || 0;
        $('pv-value').textContent = (isPct ? n(v) + '%' : n(v) + ' ' + currency) + ' ' + t.off;

        const terms = [];
        const max = parseFloat($('max_discount').value);
        if (isPct && max > 0) terms.push(t.max.replace(':amount', n(max) + ' ' + currency));
        const min = parseFloat($('min_order_total').value);
        if (min > 0) terms.push(t.min.replace(':amount', n(min) + ' ' + currency));
        const per = parseInt($('per_user_limit').value, 10);
        if (per > 0) terms.push(t.perUser.replace(':count', per));
        const lim = parseInt($('usage_limit').value, 10);
        if (lim > 0) terms.push(t.limit.replace(':count', lim));
        if ($('starts_at').value) terms.push(t.from + ' ' + $('starts_at').value.replace('T', ' '));
        if ($('expires_at').value) terms.push(t.until + ' ' + $('expires_at').value.replace('T', ' '));
        $('pv-terms').innerHTML = terms.map(x => '<div>• ' + x.replace(/[&<>]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[c])) + '</div>').join('');
    };

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});
</script>
@endpush
