@extends('admin.layouts.app')

@use('App\Models\Prescription')

@section('title', __('prescriptions.prescription').' '.$rx->code)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.prescriptions.index') }}">{{ __('prescriptions.title') }}</a></li>
    <li class="breadcrumb-item active"><bdi>{{ $rx->code }}</bdi></li>
@endsection

@php
    $imageUrl = route('admin.prescriptions.image', $rx);
    $phone = $rx->user->phone;
@endphp

@section('content')
<div class="rx-page row">

    {{-- ========== Image ========== --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <span class="badge bg-{{ $rx->statusColor() }} fs-6"><i class="bi {{ Prescription::STATUS_ICONS[$rx->status] }}"></i> {{ __('prescriptions.status_'.$rx->status) }}</span>
                        <span class="text-muted small ms-2">{{ __('prescriptions.uploaded') }}: {{ $rx->created_at->translatedFormat('d M Y – H:i') }} ({{ $rx->created_at->diffForHumans() }})</span>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-light" data-rx="zoom-out" title="−"><i class="bi bi-zoom-out"></i></button>
                        <button type="button" class="btn btn-light" data-rx="zoom-in" title="+"><i class="bi bi-zoom-in"></i></button>
                        <button type="button" class="btn btn-light" data-rx="rotate" title="{{ __('prescriptions.rotate') }}"><i class="bi bi-arrow-clockwise"></i></button>
                        <a href="{{ $imageUrl }}" target="_blank" class="btn btn-light" title="{{ __('prescriptions.open_full') }}"><i class="bi bi-box-arrow-up-right"></i></a>
                    </div>
                </div>
                <div class="rx-viewer" id="rx-viewer">
                    <img src="{{ $imageUrl }}" alt="{{ $rx->code }}" id="rx-image">
                    <div id="rx-image-missing" class="text-muted p-5 text-center d-none">
                        <i class="bi bi-image fs-1 d-block"></i>{{ __('prescriptions.image_missing') }}
                    </div>
                </div>
            </div>
        </div>

        @if ($rx->customer_notes)
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-chat-left-text me-1 text-primary"></i> {{ __('prescriptions.customer_notes') }}</h5>
                    <p class="mb-0">{{ $rx->customer_notes }}</p>
                </div>
            </div>
        @endif
    </div>

    {{-- ========== Side ========== --}}
    <div class="col-lg-5">

        {{-- Customer --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-person me-1 text-primary"></i> {{ __('admin.customer') }}</h5>
                <div class="fw-semibold text-navy">{{ $rx->user->name }}</div>
                <div class="d-flex gap-2 mt-2">
                    @if ($phone)
                        <a href="tel:{{ $phone }}" class="btn btn-sm btn-light"><i class="bi bi-telephone"></i> <bdi>{{ $phone }}</bdi></a>
                        <a href="https://wa.me/{{ str_starts_with($phone, '0') ? '2'.$phone : $phone }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i></a>
                    @endif
                </div>
                <div class="small text-muted mt-2">{{ __('admin.branch') }}: {{ $rx->branch?->name ?? __('prescriptions.no_branch') }}</div>
                @if ($previous->isNotEmpty())
                    <div class="small mt-2">
                        <span class="text-muted">{{ __('prescriptions.previous') }}:</span>
                        @foreach ($previous as $p)
                            <a href="{{ route('admin.prescriptions.show', $p) }}" class="badge bg-{{ $p->statusColor() }}-subtle text-{{ $p->statusColor() }} text-decoration-none"><bdi>{{ $p->code }}</bdi></a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Result (converted / rejected) --}}
        @if ($rx->status === 'converted' && $rx->order)
            <div class="alert alert-success d-flex align-items-center gap-2">
                <i class="bi bi-cart-check fs-4"></i>
                <div>
                    {{ __('prescriptions.converted_to') }}
                    <a href="{{ route('admin.orders.show', $rx->order) }}" class="fw-bold"><bdi>{{ $rx->order->number }}</bdi></a>
                    — <span class="badge bg-{{ $rx->order->statusColor() }}">{{ __('admin.status_'.$rx->order->status) }}</span>
                </div>
            </div>
        @endif

        @if ($rx->reviewer || $rx->pharmacist_notes)
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-clipboard2-pulse me-1 text-primary"></i> {{ __('prescriptions.review_info') }}</h5>
                    @if ($rx->reviewer)
                        <div class="small"><span class="text-muted">{{ __('prescriptions.reviewer') }}:</span> {{ $rx->reviewer->name }}
                            @if ($rx->reviewed_at) · {{ $rx->reviewed_at->translatedFormat('d M – H:i') }} @endif
                        </div>
                    @endif
                    @if ($rx->pharmacist_notes)
                        <div class="mt-2 p-2 rounded {{ $rx->status === 'rejected' ? 'bg-danger-subtle' : 'bg-light' }}">{{ $rx->pharmacist_notes }}</div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Review actions --}}
        @if ($next)
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-clipboard-check me-1 text-primary"></i> {{ __('prescriptions.review') }}</h5>
                    <form method="POST" action="{{ route('admin.prescriptions.review', $rx) }}">
                        @csrf @method('PATCH')
                        <label class="form-label small" for="pharmacist_notes">{{ __('prescriptions.pharmacist_notes') }}</label>
                        <textarea name="pharmacist_notes" id="pharmacist_notes" rows="2" class="form-control @error('pharmacist_notes') is-invalid @enderror"
                                  placeholder="{{ __('prescriptions.notes_placeholder') }}">{{ old('pharmacist_notes') }}</textarea>
                        @error('pharmacist_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @foreach ($next as $to)
                                <button type="submit" name="status" value="{{ $to }}"
                                        class="btn btn-{{ $to === 'rejected' ? 'outline-danger' : Prescription::STATUS_COLORS[$to] }} flex-grow-1"
                                        @if ($to === 'rejected') onclick="return confirm(@js(__('prescriptions.confirm_reject')))" @endif>
                                    <i class="bi {{ Prescription::STATUS_ICONS[$to] }}"></i> {{ __('prescriptions.action_'.$to) }}
                                </button>
                            @endforeach
                        </div>
                        <div class="form-text">{{ __('prescriptions.reject_hint') }}</div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- ========== Convert to order ========== --}}
    @if ($rx->canConvert())
        <div class="col-12">
            <div class="card border-primary-subtle">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-cart-plus me-1 text-primary"></i> {{ __('prescriptions.convert_title') }}</h5>
                    <p class="text-muted small">{{ __('prescriptions.convert_hint') }}</p>

                    <form method="POST" action="{{ route('admin.prescriptions.convert', $rx) }}" id="convert-form" novalidate>
                        @csrf
                        <div class="row g-3">
                            {{-- Items --}}
                            <div class="col-lg-7">
                                <label class="form-label">{{ __('prescriptions.add_products') }}</label>
                                <div class="position-relative">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                                        <input type="text" id="product-search" class="form-control" autocomplete="off" placeholder="{{ __('prescriptions.search_products') }}">
                                    </div>
                                    <div id="search-results" class="search-results list-group d-none"></div>
                                </div>
                                @error('items')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                @error('items.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                                <div class="table-responsive mt-3">
                                    <table class="table align-middle products-table mb-0" id="items-table">
                                        <thead>
                                            <tr>
                                                <th>{{ __('products.product') }}</th>
                                                <th>{{ __('products.fields.price') }}</th>
                                                <th style="width:110px">{{ __('orders.qty') }}</th>
                                                <th>{{ __('admin.total') }}</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="empty-row"><td colspan="5" class="text-center text-muted py-4">{{ __('prescriptions.no_items_yet') }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-between fw-bold fs-5 text-navy mt-2 px-2">
                                    <span>{{ __('orders.subtotal') }}</span>
                                    <span id="subtotal">0.00 {{ __('admin.currency') }}</span>
                                </div>
                            </div>

                            {{-- Delivery & payment --}}
                            <div class="col-lg-5">
                                <div class="mb-3">
                                    <label class="form-label" for="branch_id">{{ __('admin.branch') }}</label>
                                    <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}" @selected(old('branch_id', $defaultBranchId) == $branch->id)>{{ $branch->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label d-block">{{ __('orders.delivery') }}</label>
                                    @foreach (['delivery', 'pickup'] as $dt)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="delivery_type" id="dt-{{ $dt }}" value="{{ $dt }}" @checked(old('delivery_type', 'delivery') === $dt)>
                                            <label class="form-check-label" for="dt-{{ $dt }}">{{ __('orders.delivery_'.$dt) }}</label>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mb-3" id="address-group">
                                    <label class="form-label" for="shipping_address">{{ __('orders.address') }}</label>
                                    <textarea name="shipping_address" id="shipping_address" rows="2" class="form-control @error('shipping_address') is-invalid @enderror">{{ old('shipping_address', $address?->toLine()) }}</textarea>
                                    @error('shipping_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label" for="customer_phone">{{ __('prescriptions.phone') }}</label>
                                        <input type="text" name="customer_phone" id="customer_phone" dir="ltr" class="form-control @error('customer_phone') is-invalid @enderror" value="{{ old('customer_phone', $address?->phone ?? $phone) }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label" for="payment_method">{{ __('orders.payment') }}</label>
                                        <select name="payment_method" id="payment_method" class="form-select">
                                            @foreach (['cash', 'card', 'wallet'] as $pm)
                                                <option value="{{ $pm }}" @selected(old('payment_method', 'cash') === $pm)>{{ __('orders.method_'.$pm) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="notes">{{ __('prescriptions.order_notes') }}</label>
                                    <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="{{ __('prescriptions.order_notes_placeholder') }}">{{ old('notes') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-primary w-100" id="convert-btn" disabled>
                                    <i class="bi bi-cart-check"></i> {{ __('prescriptions.create_order') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // ===== Image viewer: zoom / rotate =====
    const img = document.getElementById('rx-image');
    img?.addEventListener('error', () => {
        img.classList.add('d-none');
        document.getElementById('rx-image-missing').classList.remove('d-none');
    });
    let scale = 1, rotation = 0;
    const apply = () => img && (img.style.transform = `scale(${scale}) rotate(${rotation}deg)`);
    document.querySelectorAll('[data-rx]').forEach(btn => btn.addEventListener('click', () => {
        const a = btn.dataset.rx;
        if (a === 'zoom-in') scale = Math.min(scale + 0.25, 4);
        if (a === 'zoom-out') scale = Math.max(scale - 0.25, 0.5);
        if (a === 'rotate') rotation = (rotation + 90) % 360;
        apply();
    }));

    // ===== Convert form =====
    const form = document.getElementById('convert-form');
    if (!form) return;

    const searchUrl = @json(route('admin.products.search'));
    const currency = @json(__('admin.currency'));
    const t = {
        stock: @json(__('prescriptions.in_stock')),
        noStock: @json(__('prescriptions.no_stock')),
        noResults: @json(__('prescriptions.no_results')),
        remove: @json(__('products.delete')),
    };
    const restored = @json($restoredItems);

    const search = document.getElementById('product-search');
    const results = document.getElementById('search-results');
    const tbody = document.querySelector('#items-table tbody');
    const emptyRow = tbody.querySelector('.empty-row');
    const branch = document.getElementById('branch_id');
    const submit = document.getElementById('convert-btn');
    const items = new Map(); // product_id -> {data, qty}
    const fmt = (n) => n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ' + currency;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const render = () => {
        tbody.querySelectorAll('tr.item-row').forEach(r => r.remove());
        let subtotal = 0, i = 0;
        items.forEach(({data, qty}, id) => {
            subtotal += data.price * qty;
            const low = data.stock < qty;
            const tr = document.createElement('tr');
            tr.className = 'item-row';
            tr.innerHTML = `
                <td>
                    <div class="fw-semibold text-navy">${esc(data.name)} ${data.rx ? '<span class="badge bg-info-subtle text-info">Rx</span>' : ''}</div>
                    <div class="small text-muted"><bdi>${esc(data.sku)}</bdi> ${data.strength ? '· <bdi>' + esc(data.strength) + '</bdi>' : ''}
                        · <span class="${low ? 'text-danger fw-semibold' : 'text-success'}">${data.stock > 0 ? t.stock.replace(':qty', data.stock) : t.noStock}</span></div>
                    <input type="hidden" name="items[${i}][product_id]" value="${id}">
                </td>
                <td class="text-nowrap">${fmt(data.price)}</td>
                <td><input type="number" min="1" max="100" name="items[${i}][quantity]" value="${qty}" class="form-control form-control-sm qty" data-id="${id}" dir="ltr"></td>
                <td class="fw-semibold text-nowrap">${fmt(data.price * qty)}</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove" data-id="${id}" title="${esc(t.remove)}"><i class="bi bi-x-lg"></i></button></td>`;
            tbody.appendChild(tr);
            i++;
        });
        emptyRow.classList.toggle('d-none', items.size > 0);
        document.getElementById('subtotal').textContent = fmt(subtotal);
        submit.disabled = items.size === 0;
    };

    tbody.addEventListener('input', (e) => {
        if (!e.target.classList.contains('qty')) return;
        const it = items.get(Number(e.target.dataset.id));
        it.qty = Math.max(1, parseInt(e.target.value || '1', 10));
        render();
        const el = tbody.querySelector(`.qty[data-id="${e.target.dataset.id}"]`);
        el.focus();
    });
    tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove');
        if (!btn) return;
        items.delete(Number(btn.dataset.id));
        render();
    });

    const add = (data) => {
        const existing = items.get(data.id);
        if (existing) existing.qty++;
        else items.set(data.id, {data, qty: 1});
        render();
    };

    let timer, controller;
    const doSearch = async () => {
        const q = search.value.trim();
        if (q.length < 2) { results.classList.add('d-none'); return; }
        controller?.abort();
        controller = new AbortController();
        try {
            const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}&branch_id=${branch.value}`, {
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                signal: controller.signal,
            });
            const list = await res.json();
            results.innerHTML = list.length ? '' : `<div class="list-group-item text-muted small">${esc(t.noResults)}</div>`;
            list.forEach(p => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                b.innerHTML = `<span><span class="fw-semibold">${esc(p.name)}</span> ${p.rx ? '<span class="badge bg-info-subtle text-info">Rx</span>' : ''}
                    <small class="text-muted d-block">${esc(p.ingredient || '')} ${p.strength ? '· ' + esc(p.strength) : ''}</small></span>
                    <span class="text-nowrap small"><span class="${p.stock > 0 ? 'text-success' : 'text-danger'}">${p.stock}</span> · ${fmt(p.price)}</span>`;
                b.addEventListener('click', () => { add(p); search.value = ''; results.classList.add('d-none'); search.focus(); });
                results.appendChild(b);
            });
            results.classList.remove('d-none');
        } catch (e) { if (e.name !== 'AbortError') console.error(e); }
    };
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(doSearch, 250); });
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); results.querySelector('button')?.click(); } });
    document.addEventListener('click', (e) => { if (!e.target.closest('#search-results, #product-search')) results.classList.add('d-none'); });

    // تغيير الفرع بيغيّر المخزون المعروض: نعيد تحميل بيانات المنتجات المختارة
    branch.addEventListener('change', async () => {
        for (const [id, it] of items) {
            const res = await fetch(`${searchUrl}?q=${encodeURIComponent(it.data.sku)}&branch_id=${branch.value}`, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            const fresh = (await res.json()).find(p => p.id === id);
            if (fresh) it.data = fresh;
        }
        render();
    });

    // العنوان مطلوب للتوصيل بس
    const toggleAddress = () => document.getElementById('address-group').classList.toggle('d-none', form.delivery_type.value === 'pickup');
    form.querySelectorAll('[name=delivery_type]').forEach(r => r.addEventListener('change', toggleAddress));
    toggleAddress();

    // استرجاع المنتجات لو الفورم رجع بأخطاء
    restored.forEach(({data, qty}) => items.set(data.id, {data, qty}));
    render();
});
</script>
@endpush
