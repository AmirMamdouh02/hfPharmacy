@extends('admin.layouts.app')

@use('App\Models\StockTransfer')
@use('App\Services\StockTransfers')

@section('title', __('transfers.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('transfers.title') }}</li>
@endsection

@php
    $user = auth()->user();
    $tab = fn (?string $s) => route('admin.transfers.index', array_filter(['status' => $s]));
@endphp

@section('content')
<div class="row">
    <div class="col-xl-4 order-xl-2">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-arrow-left-right me-1 text-primary"></i> {{ __('transfers.new') }}</h5>
                <form method="POST" action="{{ route('admin.transfers.store') }}" id="transfer-form" novalidate>
                    @csrf
                    <div class="mb-2 position-relative">
                        <label class="form-label">{{ __('transfers.product') }}</label>
                        <input type="search" class="form-control @error('product_id') is-invalid @enderror" id="tr-search" placeholder="{{ __('products.search_placeholder') }}" autocomplete="off" data-url="{{ route('admin.products.search') }}">
                        <input type="hidden" name="product_id" id="tr-product" value="{{ old('product_id') }}">
                        <div class="list-group search-results d-none" id="tr-results"></div>
                        @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="small mb-2 d-none" id="tr-stock" data-url="{{ route('admin.transfers.stock') }}"></div>
                    <div class="mb-2">
                        <label class="form-label" for="from_branch_id">{{ __('transfers.from') }}</label>
                        <select name="from_branch_id" id="from_branch_id" class="form-select @error('from_branch_id') is-invalid @enderror">
                            @foreach ($branches as $b)
                                @if ($user->isAdmin() || $b->id !== $user->branch_id)
                                    <option value="{{ $b->id }}" @selected((int) old('from_branch_id') === $b->id)>{{ $b->name }}</option>
                                @endif
                            @endforeach
                        </select>
                        @error('from_branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="to_branch_id">{{ __('transfers.to') }}</label>
                        @if ($user->isAdmin())
                            <select name="to_branch_id" id="to_branch_id" class="form-select">
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}" @selected((int) old('to_branch_id') === $b->id)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" class="form-control" value="{{ $user->branch?->name }}" disabled>
                        @endif
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="quantity">{{ __('orders.qty') }}</label>
                        <input type="number" name="quantity" id="quantity" min="1" dir="ltr" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity', 1) }}">
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="note">{{ __('orders.note') }}</label>
                        <input type="text" name="note" id="note" maxlength="500" class="form-control" value="{{ old('note') }}" placeholder="{{ __('transfers.note_placeholder') }}">
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-send"></i> {{ __('transfers.request') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8 order-xl-1">
        <div class="status-tabs mb-3">
            <a href="{{ $tab(null) }}" class="status-tab {{ $status ? '' : 'active' }}">{{ __('products.all') }} <span class="count">{{ $counts->sum() }}</span></a>
            @foreach (array_keys(StockTransfer::STATUS_COLORS) as $s)
                <a href="{{ $tab($s) }}" class="status-tab {{ $status === $s ? 'active' : '' }}">{{ __('transfers.status_'.$s) }} <span class="count">{{ $counts[$s] ?? 0 }}</span></a>
            @endforeach
        </div>

        <div class="card">
            <div class="card-body pt-3">
                @if ($transfers->isEmpty())
                    <div class="text-center text-muted py-5"><i class="bi bi-arrow-left-right fs-1 d-block mb-2"></i>{{ __('transfers.none') }}</div>
                @else
                    @foreach ($transfers as $t)
                        <div class="transfer-row">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-navy"><bdi class="text-muted small">{{ $t->code }}</bdi> {{ $t->product->name }} <span class="badge bg-light text-dark border">× {{ $t->quantity }}</span></div>
                                    <div class="small mt-1">
                                        <span class="fw-semibold">{{ $t->fromBranch->name }}</span>
                                        <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} mx-1 text-primary"></i>
                                        <span class="fw-semibold">{{ $t->toBranch->name }}</span>
                                        <span class="text-muted">· {{ $t->created_at->diffForHumans() }} · {{ $t->requester?->name }}</span>
                                    </div>
                                    @if ($t->note)<div class="small text-muted"><i class="bi bi-chat-left-text"></i> {{ $t->note }}</div>@endif
                                    @if ($t->reply_note)<div class="small {{ $t->status === 'rejected' ? 'text-danger' : 'text-muted' }}"><i class="bi bi-reply"></i> {{ $t->reply_note }}</div>@endif
                                </div>
                                <span class="badge bg-{{ StockTransfer::STATUS_COLORS[$t->status] }} align-self-start">{{ __('transfers.status_'.$t->status) }}</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                @if (StockTransfers::canSend($user, $t))
                                    <form method="POST" action="{{ route('admin.transfers.send', $t) }}" class="d-flex gap-2">@csrf
                                        <input type="text" name="reply_note" class="form-control form-control-sm" placeholder="{{ __('transfers.reply_placeholder') }}" maxlength="500">
                                        <button class="btn btn-sm btn-success text-nowrap"><i class="bi bi-truck"></i> {{ __('transfers.send') }}</button>
                                        <button class="btn btn-sm btn-outline-danger text-nowrap" formaction="{{ route('admin.transfers.reject', $t) }}"><i class="bi bi-x"></i> {{ __('transfers.reject') }}</button>
                                    </form>
                                @endif
                                @if (StockTransfers::canReceive($user, $t))
                                    <form method="POST" action="{{ route('admin.transfers.receive', $t) }}">@csrf
                                        <button class="btn btn-sm btn-primary"><i class="bi bi-box-arrow-in-down"></i> {{ __('transfers.receive') }}</button>
                                    </form>
                                @endif
                                @if (StockTransfers::canCancel($user, $t))
                                    <form method="POST" action="{{ route('admin.transfers.cancel', $t) }}">@csrf
                                        <button class="btn btn-sm btn-outline-secondary">{{ __('transfers.cancel') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-center mt-3">{{ $transfers->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('tr-search'), box = document.getElementById('tr-results'),
          hidden = document.getElementById('tr-product'), stock = document.getElementById('tr-stock'), from = document.getElementById('from_branch_id');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let timer;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        hidden.value = '';
        const q = input.value.trim();
        if (q.length < 2) { box.classList.add('d-none'); return; }
        timer = setTimeout(async () => {
            const items = await (await fetch(`${input.dataset.url}?q=${encodeURIComponent(q)}`, {headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})).json();
            box.innerHTML = items.map(p => `<button type="button" class="list-group-item list-group-item-action" data-id="${p.id}" data-name="${esc(p.name)}">${esc(p.name)} <small class="text-muted">${esc(p.sku)}</small></button>`).join('');
            box.classList.toggle('d-none', !items.length);
        }, 250);
    });
    box.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-id]');
        if (!b) return;
        hidden.value = b.dataset.id; input.value = b.dataset.name; box.classList.add('d-none');
        // المخزون في كل فرع، واختيار الفرع اللي عنده أكتر كمية
        const rows = await (await fetch(`${stock.dataset.url}?product_id=${b.dataset.id}`, {headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})).json();
        stock.innerHTML = rows.map(r => `<span class="badge ${r.qty ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'} me-1">${esc(r.name)}: ${r.qty}</span>`).join('');
        stock.classList.remove('d-none');
        const best = rows.filter(r => [...from.options].some(o => +o.value === r.id)).sort((a, c) => c.qty - a.qty)[0];
        if (best) from.value = best.id;
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('#tr-results, #tr-search')) box.classList.add('d-none'); });
})();
</script>
@endpush
