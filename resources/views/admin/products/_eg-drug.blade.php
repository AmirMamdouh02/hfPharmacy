{{-- دليل الأدوية المصري: بحث وملء بيانات المنتج تلقائي + ربطه بالسعر الرسمي --}}
@php
    $egId = old('eg_drug_id', $product->eg_drug_id);
    $eg = $product->eg_drug_id && (int) $egId === (int) $product->eg_drug_id ? $product->eg_data : null;
@endphp
<div class="card eg-card" id="eg-card"
     data-url="{{ route('admin.products.eg-search', ['except' => $product->id]) }}"
     data-currency="{{ __('admin.currency') }}">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="card-title pb-0 mb-0"><i class="bi bi-journal-medical me-1"></i> {{ __('egdrugs.title') }}</h5>
            <span class="badge bg-success-subtle text-success-emphasis">{{ __('egdrugs.badge') }}</span>
        </div>
        <p class="small text-muted mt-1 mb-3">{{ __('egdrugs.form_hint') }}</p>

        <input type="hidden" name="eg_drug_id" id="eg_drug_id" value="{{ $egId }}">

        {{-- الدوا المربوط --}}
        <div class="eg-linked {{ $egId ? '' : 'd-none' }}" id="eg-linked">
            <i class="bi bi-link-45deg"></i>
            <div class="flex-grow-1 min-w-0">
                <strong id="eg-linked-name">{{ $eg['arabic'] ?? ($egId ? '#'.$egId : '') }}</strong>
                <small id="eg-linked-meta" dir="ltr">{{ $eg ? trim(($eg['name'] ?? '').' · '.($eg['company'] ?? ''), ' ·') : '' }}</small>
            </div>
            <span class="eg-price" id="eg-linked-price">@if (! empty($eg['price'])){{ __('egdrugs.official_short', ['price' => number_format($eg['price'], 2)]) }}@endif</span>
            <button type="button" class="btn btn-sm btn-light" id="eg-unlink" title="{{ __('egdrugs.unlink') }}"><i class="bi bi-x-lg"></i> <span class="d-none d-sm-inline">{{ __('egdrugs.unlink') }}</span></button>
        </div>

        <div class="position-relative mt-2">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control" id="eg-search" placeholder="{{ __('egdrugs.search_placeholder') }}" autocomplete="off" maxlength="80">
            </div>
            <div class="eg-results d-none" id="eg-results" role="listbox"></div>
        </div>
        <div class="form-check form-switch mt-2 {{ $product->exists ? '' : 'd-none' }}">
            <input class="form-check-input" type="checkbox" id="eg-overwrite" @checked(! $product->exists)>
            <label class="form-check-label small" for="eg-overwrite">{{ __('egdrugs.overwrite') }}</label>
        </div>
        <div class="small text-success mt-2 d-none" id="eg-filled"><i class="bi bi-check2-circle"></i> {{ __('egdrugs.filled') }}</div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const card = document.getElementById('eg-card');
    if (!card) return;
    const T = {{ Js::from([
        'searching' => __('egdrugs.searching'),
        'none' => __('egdrugs.none'),
        'error' => __('egdrugs.unavailable'),
        'use' => __('egdrugs.use'),
        'linked_to' => __('egdrugs.linked_to'),
        'official' => __('egdrugs.official_short'),
        'no_price' => __('egdrugs.no_price'),
    ]) }};
    const input = document.getElementById('eg-search');
    const box = document.getElementById('eg-results');
    const hidden = document.getElementById('eg_drug_id');
    const linked = document.getElementById('eg-linked');
    const overwrite = document.getElementById('eg-overwrite');
    const filledNote = document.getElementById('eg-filled');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (n) => Number(n).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let items = [], timer, ctrl;

    const render = (html) => { box.innerHTML = html; box.classList.remove('d-none'); };
    const search = async (q) => {
        ctrl?.abort(); ctrl = new AbortController();
        render(`<div class="eg-msg"><span class="spinner-border spinner-border-sm"></span> ${esc(T.searching)}</div>`);
        try {
            const url = new URL(card.dataset.url, location.origin); url.searchParams.set('q', q);
            const res = await fetch(url, {headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, signal: ctrl.signal});
            if (!res.ok) throw new Error(res.status);
            items = (await res.json()).results || [];
            if (!items.length) return render(`<div class="eg-msg">${esc(T.none)}</div>`);
            render(items.map((d, i) => `
                <button type="button" class="eg-item" data-i="${i}" role="option">
                    <span class="eg-item-main">
                        <strong>${esc(d.arabic || d.name)}</strong>
                        <small dir="ltr">${esc(d.name)}</small>
                        <small class="eg-item-meta">${esc(d.active)}${d.company ? ' · ' + esc(d.company) : ''}</small>
                        ${d.linked_to ? `<small class="text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i> ${esc(T.linked_to.replace(':name', d.linked_to))}</small>` : ''}
                    </span>
                    <span class="eg-item-side">
                        <b>${d.price ? money(d.price) + ' ' + esc(card.dataset.currency) : esc(T.no_price)}</b>
                        <span class="btn btn-sm btn-primary">${esc(T.use)}</span>
                    </span>
                </button>`).join(''));
        } catch (e) {
            if (e.name !== 'AbortError') render(`<div class="eg-msg text-danger"><i class="bi bi-wifi-off"></i> ${esc(T.error)}</div>`);
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { box.classList.add('d-none'); return; }
        timer = setTimeout(() => search(q), 350);
    });
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); if (input.value.trim().length >= 2) search(input.value.trim()); } });

    const setOfficial = (price) => {
        const hint = document.getElementById('official-hint');
        if (hint) { hint.dataset.official = price || ''; hint.dispatchEvent(new Event('official:changed')); }
    };

    box.addEventListener('click', (e) => {
        const b = e.target.closest('.eg-item');
        if (!b) return;
        const d = items[b.dataset.i];
        const force = overwrite.checked;
        Object.entries(d.fill).forEach(([field, value]) => {
            if (field === 'eg_drug_id') return;
            const el = document.getElementById(field);
            if (!el || (!force && el.value.trim() !== '')) return;
            el.value = value;
            el.dispatchEvent(new Event('input', {bubbles: true}));
            el.dispatchEvent(new Event('change', {bubbles: true}));
            el.classList.add('eg-flash');
            setTimeout(() => el.classList.remove('eg-flash'), 1600);
        });
        hidden.value = d.id;
        document.getElementById('eg-linked-name').textContent = d.arabic || d.name;
        document.getElementById('eg-linked-meta').textContent = [d.name, d.company].filter(Boolean).join(' · ');
        document.getElementById('eg-linked-price').textContent = d.price ? T.official.replace(':price', money(d.price)) : '';
        linked.classList.remove('d-none');
        filledNote.classList.remove('d-none');
        setOfficial(d.price);
        box.classList.add('d-none');
        input.value = '';
    });

    document.getElementById('eg-unlink').addEventListener('click', () => {
        hidden.value = '';
        linked.classList.add('d-none');
        filledNote.classList.add('d-none');
        setOfficial('');
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('#eg-results, #eg-search')) box.classList.add('d-none'); });
})();
</script>
@endpush
