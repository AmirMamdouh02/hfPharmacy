@extends('store.layouts.app')

@section('title', __('checkout.title'))

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $oldType = old('delivery_type', $addresses->isEmpty() && $pickupAllowed ? 'pickup' : 'delivery');
    $oldAddress = old('address_id', session('new_address_id') ?? $addresses->first()?->id ?? 'new');
    $oldBranch = (int) old('branch_id', $defaultBranch?->id);
    $err = fn ($f) => $errors->has($f) ? 'is-invalid' : '';
    $step = 0;
    $checkoutJs = [
        'quoteUrl' => route('store.checkout.quote'),
        'currency' => __('admin.currency'),
        'free' => __('orders.free'),
        'applied' => __('checkout.coupon_applied'),
    ];
@endphp

@section('content')
<section class="page-band">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('store.cart') }}">{{ __('store.cart') }}</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ __('checkout.title') }}</li>
                    </ol>
                </nav>
                <h1 class="page-title"><span class="pt-icon"><i class="bi bi-shield-lock"></i></span>{{ __('checkout.title') }}</h1>
                <p class="text-muted small mb-0 mt-1">{{ __('checkout.subtitle') }}</p>
            </div>
            @include('store.partials.checkout-steps', ['active' => 2])
        </div>
    </div>
</section>

<div class="container pb-4">

    @foreach ($notices as $notice)
        <div class="alert alert-warning py-2 small">{{ $notice }}</div>
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon"></i> {{ __('admin.form_errors') }}</div>
            <ul class="mb-0 small">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('store.checkout.place') }}" enctype="multipart/form-data" id="checkout-form" novalidate>
        @csrf
        <input type="hidden" name="delivery_zone_id" id="delivery_zone_id" value="{{ old('delivery_zone_id') }}">
        <div class="row g-4">
            <div class="col-lg-8">

                {{-- 1. Delivery type --}}
                <div class="co-step">
                    <h5><span class="co-num">{{ ++$step }}</span> {{ __('checkout.how_receive') }} <i class="bi bi-signpost-split co-h-icon"></i></h5>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="co-option">
                                <input type="radio" name="delivery_type" value="delivery" @checked($oldType === 'delivery')>
                                <span><i class="bi bi-truck"></i> <strong>{{ __('orders.delivery_delivery') }}</strong><small>{{ __('checkout.delivery_hint') }}</small></span>
                            </label>
                        </div>
                        @if ($pickupAllowed)
                            <div class="col-sm-6">
                                <label class="co-option">
                                    <input type="radio" name="delivery_type" value="pickup" @checked($oldType === 'pickup')>
                                    <span><i class="bi bi-shop"></i> <strong>{{ __('orders.delivery_pickup') }}</strong><small>{{ __('checkout.pickup_hint') }}</small></span>
                                </label>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 2. Address --}}
                <div class="co-step" id="address-step">
                    <h5><span class="co-num">{{ ++$step }}</span> {{ __('checkout.address') }} <i class="bi bi-geo-alt co-h-icon"></i></h5>
                    @error('address_id')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <div class="d-grid gap-2">
                        @foreach ($addresses as $a)
                            <label class="co-option">
                                <input type="radio" name="address_id" value="{{ $a->id }}" @checked((string) $oldAddress === (string) $a->id)>
                                <span>
                                    <strong>{{ $a->label ?: __('orders.address') }}</strong>
                                    @if ($a->is_default)<em class="badge bg-primary-subtle text-primary ms-1">{{ __('customers.default') }}</em>@endif
                                    <small>{{ $a->toLine() }}</small>
                                    <small><bdi>{{ $a->phone }}</bdi> · {{ $a->recipient_name }}</small>
                                </span>
                            </label>
                        @endforeach
                        <label class="co-option">
                            <input type="radio" name="address_id" value="new" @checked((string) $oldAddress === 'new')>
                            <span><i class="bi bi-plus-circle"></i> <strong>{{ __('checkout.new_address') }}</strong></span>
                        </label>
                    </div>

                    <div class="co-new-address mt-3 {{ (string) $oldAddress === 'new' ? '' : 'd-none' }}" id="new-address">
                        <div class="row g-2">
                            @foreach ([
                                ['recipient_name', 6, auth()->user()->name, 'text'], ['phone', 6, auth()->user()->phone, 'tel'],
                                ['city', 4, null, 'text'], ['area', 4, null, 'text'], ['label', 4, null, 'text'],
                                ['street', 12, null, 'text'],
                                ['building', 4, null, 'text'], ['floor', 4, null, 'text'], ['apartment', 4, null, 'text'],
                                ['landmark', 12, null, 'text'],
                            ] as [$field, $col, $default, $type])
                                <div class="col-sm-{{ $col }}">
                                    <label class="form-label small fw-semibold" for="new_{{ $field }}">
                                        {{ __('account.address_fields.'.$field) }}
                                        @if (in_array($field, ['recipient_name', 'phone', 'city', 'area', 'street'], true))<span class="text-danger">*</span>@endif
                                    </label>
                                    <input type="{{ $type }}" id="new_{{ $field }}" name="new_{{ $field }}" value="{{ old('new_'.$field, $default) }}"
                                           class="form-control {{ $err('new_'.$field) }}" @if ($type === 'tel') dir="ltr" @endif
                                           @if ($field === 'label') placeholder="{{ __('account.label_placeholder') }}" @endif
                                           @if ($field === 'landmark') placeholder="{{ __('account.landmark_placeholder') }}" @endif>
                                    @error('new_'.$field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 3. Branch --}}
                <div class="co-step">
                    <h5><span class="co-num">{{ ++$step }}</span> <span data-when="delivery">{{ __('checkout.branch_delivery') }}</span><span data-when="pickup">{{ __('checkout.branch_pickup') }}</span></h5>
                    @error('branch_id')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    @if (! $defaultBranch)
                        <div class="alert alert-warning small">{{ __('checkout.no_branch_can') }}</div>
                    @endif
                    <div class="d-grid gap-2">
                        @foreach ($branches as $row)
                            <label class="co-option {{ $row->can_fulfill ? '' : 'disabled' }}">
                                <input type="radio" name="branch_id" value="{{ $row->branch->id }}" @checked($oldBranch === $row->branch->id) @disabled(! $row->can_fulfill)>
                                <span>
                                    <strong>{{ $row->branch->name }}</strong>
                                    @if ($row->can_fulfill)
                                        <em class="badge bg-success-subtle text-success ms-1">{{ __('checkout.all_available') }}</em>
                                    @else
                                        <em class="badge bg-secondary-subtle text-secondary ms-1">{{ __('checkout.missing_items', ['count' => $row->missing]) }}</em>
                                    @endif
                                    <small>{{ $row->branch->address }}، {{ $row->branch->city }} @if ($row->branch->working_hours)· <bdi>{{ $row->branch->working_hours }}</bdi>@endif</small>
                                    @if ($row->branch->zones->isEmpty())
                                        <small data-when="delivery">{{ __('orders.delivery_fee') }}: {{ (float) $row->branch->delivery_fee > 0 ? $money($row->branch->delivery_fee) : __('orders.free') }}</small>
                                    @else
                                        <small data-when="delivery">{{ __('checkout.zones_fee', ['min' => $money($row->branch->zones->min('fee')), 'max' => $money($row->branch->zones->max('fee'))]) }}</small>
                                    @endif
                                </span>
                            </label>
                            {{-- مناطق توصيل الفرع (بتظهر لما الفرع ده يبقى مختار والتوصيل للبيت) --}}
                            @if ($row->branch->zones->isNotEmpty() && $row->can_fulfill)
                                <div class="zone-pick d-none" data-zone-branch="{{ $row->branch->id }}">
                                    <label class="form-label small fw-semibold" for="zone-{{ $row->branch->id }}"><i class="bi bi-geo-alt text-primary"></i> {{ __('checkout.zone') }} <span class="text-danger">*</span></label>
                                    <select id="zone-{{ $row->branch->id }}" class="form-select {{ $err('delivery_zone_id') }}" data-zone-select>
                                        <option value="">{{ __('checkout.zone_choose') }}</option>
                                        @foreach ($row->branch->zones as $z)
                                            <option value="{{ $z->id }}" @selected((int) old('delivery_zone_id') === $z->id)>{{ $z->name }} — {{ (float) $z->fee > 0 ? $money($z->fee) : __('orders.free') }}</option>
                                        @endforeach
                                    </select>
                                    @error('delivery_zone_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- 4. Prescription --}}
                @if ($has_rx)
                    <div class="co-step co-rx">
                        <h5><span class="co-num">{{ ++$step }}</span> {{ __('checkout.prescription') }} <i class="bi bi-file-earmark-medical co-h-icon"></i></h5>
                        <p class="small text-muted">{{ __('checkout.rx_text') }}</p>
                        <div class="mb-2 small fw-semibold">
                            {{ __('checkout.rx_items') }}:
                            @foreach ($lines->filter(fn ($l) => $l->product->requires_prescription) as $l)
                                <span class="badge badge-rx">{{ $l->product->name }}</span>
                            @endforeach
                        </div>
                        @error('prescription')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror

                        <label class="form-label fw-semibold" for="prescription_image">{{ __('checkout.rx_upload') }}</label>
                        <input type="file" name="prescription_image" id="prescription_image" accept="image/jpeg,image/png,image/webp" class="form-control {{ $err('prescription_image') }}">
                        @error('prescription_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text"><i class="bi bi-shield-lock"></i> {{ __('checkout.rx_privacy') }}</div>

                        @if ($prescriptions->isNotEmpty())
                            <div class="mt-3 small fw-semibold">{{ __('checkout.rx_or_existing') }}</div>
                            <div class="d-grid gap-2 mt-2">
                                @foreach ($prescriptions as $rx)
                                    <label class="co-option">
                                        <input type="radio" name="prescription_id" value="{{ $rx->id }}" @checked(old('prescription_id') == $rx->id)>
                                        <span><strong><bdi>{{ $rx->code }}</bdi></strong> <em class="badge bg-{{ $rx->statusColor() }}-subtle text-{{ $rx->statusColor() }}">{{ __('prescriptions.status_'.$rx->status) }}</em>
                                            <small>{{ $rx->created_at->translatedFormat('d M Y') }}</small></span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                {{-- 5. Payment --}}
                <div class="co-step">
                    <h5><span class="co-num">{{ ++$step }}</span> {{ __('checkout.payment') }} <i class="bi bi-wallet2 co-h-icon"></i></h5>
                    <div class="row g-2">
                        @foreach ($paymentMethods as $m)
                            <div class="col-sm-4">
                                <label class="co-option">
                                    <input type="radio" name="payment_method" value="{{ $m }}" @checked(old('payment_method', $paymentMethods[0]) === $m)>
                                    <span><i class="bi bi-{{ ['cash' => 'cash-coin', 'card' => 'credit-card', 'wallet' => 'phone', 'online' => 'shield-lock'][$m] }}"></i> <strong>{{ __('checkout.pay_'.$m) }}</strong><small>{{ __('checkout.pay_'.$m.'_hint') }}</small></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 6. Notes --}}
                <div class="co-step">
                    <h5><span class="co-num">{{ ++$step }}</span> {{ __('checkout.notes') }} <i class="bi bi-chat-left-text co-h-icon"></i> <small class="text-muted fw-normal">({{ __('account.optional') }})</small></h5>
                    <textarea name="notes" rows="2" class="form-control" placeholder="{{ __('checkout.notes_placeholder') }}">{{ old('notes') }}</textarea>
                </div>
            </div>

            {{-- ===== Summary ===== --}}
            <div class="col-lg-4">
                <div class="summary-box">
                    <h5 class="summary-title"><i class="bi bi-receipt"></i> {{ __('store.order_summary') }}</h5>
                    <div class="co-items">
                        @foreach ($lines as $l)
                            <div class="d-flex justify-content-between small py-1">
                                <span class="text-truncate">{{ $l->product->name }} <span class="text-muted">× {{ $l->qty }}</span></span>
                                <span class="text-nowrap">{{ $money($l->total) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('store.cart') }}" class="small">{{ __('checkout.edit_cart') }}</a>

                    <div class="input-group mt-3">
                        <input type="text" name="coupon" id="coupon" value="{{ old('coupon') }}" class="form-control text-uppercase {{ $err('coupon') }}" dir="ltr" placeholder="{{ __('checkout.coupon_placeholder') }}">
                        <button type="button" class="btn btn-outline-primary" id="apply-coupon">{{ __('checkout.apply') }}</button>
                    </div>
                    <div class="small mt-1" id="coupon-msg">@error('coupon')<span class="text-danger">{{ $message }}</span>@enderror</div>

                    <hr>
                    <div class="d-flex justify-content-between mb-2"><span>{{ __('orders.subtotal') }}</span><span id="q-subtotal">{{ $money($quote['subtotal']) }}</span></div>
                    <div class="d-flex justify-content-between mb-2 text-success {{ $quote['discount'] > 0 ? '' : 'd-none' }}" id="q-discount-row"><span>{{ __('orders.discount') }}</span><span id="q-discount">− {{ $money($quote['discount']) }}</span></div>
                    {{-- نقاط الولاء --}}
                    @if ($quote['points_available'] > 0)
                        <label class="points-use">
                            <input type="checkbox" name="use_points" value="1" id="use_points" @checked(old('use_points'))>
                            <span><i class="bi bi-stars"></i> {!! __('loyalty.use_points', ['points' => '<strong>'.number_format($quote['points_available']).'</strong>', 'amount' => '<strong>'.$money($quote['points_available_value'] ?? 0).'</strong>']) !!}</span>
                        </label>
                    @endif
                    <div class="d-flex justify-content-between mb-2 text-success {{ $quote['points_discount'] > 0 ? '' : 'd-none' }}" id="q-points-row"><span><i class="bi bi-stars"></i> {{ __('loyalty.points_discount') }}</span><span id="q-points">− {{ $money($quote['points_discount']) }}</span></div>
                    <div class="d-flex justify-content-between mb-2"><span>{{ __('orders.delivery_fee') }}</span><span id="q-delivery">{{ $quote['delivery_fee'] > 0 ? $money($quote['delivery_fee']) : __('orders.free') }}</span></div>
                    <hr>
                    <div class="sum-total mt-0 pt-0 border-0"><span>{{ __('admin.total') }}</span><span id="q-total">{{ $money($quote['total']) }}</span></div>
                    @if (\App\Services\Loyalty::enabled())
                        <div class="points-earn {{ $quote['points_to_earn'] > 0 ? '' : 'd-none' }}" id="q-earn-row"><i class="bi bi-gift"></i> {!! __('loyalty.will_earn', ['points' => '<strong id="q-earn">'.number_format($quote['points_to_earn']).'</strong>']) !!}</div>
                    @endif

                    <div class="form-check mt-3">
                        <input class="form-check-input {{ $err('agree') }}" type="checkbox" name="agree" value="1" id="agree" @checked(old('agree'))>
                        <label class="form-check-label small" for="agree">{{ __('checkout.agree') }}</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-3 btn-shine" id="place-btn" @disabled(! $defaultBranch || ($minOrder > 0 && $subtotal < $minOrder))>
                        <i class="bi bi-check2-circle"></i> {{ __('checkout.place_order') }}
                    </button>
                    @if ($minOrder > 0 && $subtotal < $minOrder)
                        <div class="alert alert-warning small mt-2 mb-0">{{ __('store.min_order', ['amount' => $money($minOrder)]) }}</div>
                    @endif
                    <div class="small text-muted text-center mt-2"><i class="bi bi-info-circle"></i> {{ __('checkout.confirm_note') }}</div>
                    @include('store.partials.secure-list')
                </div>
            </div>
        </div>

        {{-- زرار تأكيد الطلب الثابت على الموبايل (بيستخبى لما الزرار الأصلي يبان) --}}
        <div class="sticky-buy co-sticky d-lg-none" id="co-sticky">
            <div class="flex-grow-1 min-w-0">
                <div class="small text-muted">{{ __('admin.total') }}</div>
                <div class="fw-bold text-navy fs-5 text-nowrap" id="q-total-sticky">{{ $money($quote['total']) }}</div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" id="place-btn-sticky" @disabled(! $defaultBranch || ($minOrder > 0 && $subtotal < $minOrder))>
                <i class="bi bi-check2-circle"></i> {{ __('checkout.place_order') }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    const C = @json($checkoutJs);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const fmt = (v) => Number(v).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ' + C.currency;
    const $ = (id) => document.getElementById(id);

    const type = () => form.querySelector('[name=delivery_type]:checked')?.value || 'delivery';
    const branch = () => form.querySelector('[name=branch_id]:checked')?.value || '';
    const zoneInput = $('delivery_zone_id');
    // منطقة التوصيل: نظهر قايمة مناطق الفرع المختار بس، وقيمتها بتتحط في الحقل المخفي
    const syncZones = () => {
        const show = type() === 'delivery';
        let value = '';
        form.querySelectorAll('[data-zone-branch]').forEach((box) => {
            const on = show && box.dataset.zoneBranch === branch();
            box.classList.toggle('d-none', !on);
            if (on) value = box.querySelector('[data-zone-select]').value;
        });
        zoneInput.value = value;
    };

    const toggle = () => {
        const t = type();
        $('address-step').classList.toggle('d-none', t !== 'delivery');
        form.querySelectorAll('[data-when]').forEach(el => el.classList.toggle('d-none', el.dataset.when !== t));
        const newSel = form.querySelector('[name=address_id]:checked')?.value === 'new';
        $('new-address').classList.toggle('d-none', !newSel);
    };

    let couponTouched = false;
    const quote = async () => {
        try {
            const res = await fetch(C.quoteUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify({branch_id: branch() || null, delivery_type: type(), coupon: $('coupon').value.trim() || null, delivery_zone_id: zoneInput.value || null, use_points: $('use_points')?.checked ? 1 : 0}),
            });
            const q = await res.json();
            $('q-subtotal').textContent = fmt(q.subtotal);
            $('q-discount').textContent = '− ' + fmt(q.discount);
            $('q-discount-row').classList.toggle('d-none', !(q.discount > 0));
            $('q-delivery').textContent = q.delivery_fee > 0 ? fmt(q.delivery_fee) : C.free;
            $('q-total').textContent = fmt(q.total);
            $('q-points').textContent = '− ' + fmt(q.points_discount);
            $('q-points-row').classList.toggle('d-none', !(q.points_discount > 0));
            if ($('q-earn')) { $('q-earn').textContent = Number(q.points_to_earn).toLocaleString(); $('q-earn-row').classList.toggle('d-none', !(q.points_to_earn > 0)); }
            $('q-total-sticky').textContent = fmt(q.total);
            const msg = $('coupon-msg');
            if (couponTouched) {
                msg.innerHTML = q.coupon_error
                    ? `<span class="text-danger">${q.coupon_error}</span>`
                    : (q.coupon ? `<span class="text-success"><i class="bi bi-check-circle"></i> ${C.applied} (${q.coupon_summary})</span>` : '');
            }
        } catch (e) {}
    };

    form.addEventListener('change', (e) => {
        if (['delivery_type', 'address_id'].includes(e.target.name)) toggle();
        if (['delivery_type', 'branch_id'].includes(e.target.name) || e.target.matches('[data-zone-select]')) { syncZones(); quote(); }
        if (e.target.name === 'use_points') quote();
        // اختيار روشتة قديمة بيلغي الصورة الجديدة والعكس
        if (e.target.name === 'prescription_id') $('prescription_image').value = '';
        if (e.target.id === 'prescription_image' && e.target.files.length) form.querySelectorAll('[name=prescription_id]').forEach(r => r.checked = false);
    });
    $('apply-coupon').addEventListener('click', () => { couponTouched = true; quote(); });
    $('coupon').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); couponTouched = true; quote(); } });

    // الزرار الثابت: لو "موافق" مش متعلّم، نوديه عليه بدل ما نبعت الفورم
    $('place-btn-sticky').addEventListener('click', (e) => {
        const agree = $('agree');
        if (agree && !agree.checked) {
            e.preventDefault();
            agree.scrollIntoView({behavior: 'smooth', block: 'center'});
            agree.classList.add('is-invalid');
            setTimeout(() => agree.focus({preventScroll: true}), 400);
        }
    });
    $('agree')?.addEventListener('change', (e) => e.target.classList.toggle('is-invalid', !e.target.checked && e.target.classList.contains('is-invalid')));

    // الزرار الثابت يستخبى لما زرار الملخص الأصلي يبقى ظاهر على الشاشة
    const sticky = $('co-sticky');
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([en]) => sticky.classList.toggle('show', !en.isIntersecting), {threshold: 0.1}).observe($('place-btn'));
    } else {
        sticky.classList.add('show');
    }

    // منع الضغط مرتين
    form.addEventListener('submit', () => {
        ['place-btn', 'place-btn-sticky'].forEach((id) => {
            const btn = $(id);
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        });
    });

    toggle();
    syncZones();
    if ($('coupon').value || zoneInput.value) { couponTouched = !!$('coupon').value; quote(); }
});
</script>
@endpush
