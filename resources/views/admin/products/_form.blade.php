@php
    $f = fn (string $field, $default = null) => old($field, $product->{$field} ?? $default);
    $stockFor = fn ($branchId) => $product->relationLoaded('branches') ? $product->branches->firstWhere('id', $branchId)?->pivot : null;
    $err = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<div class="row product-form">

    {{-- ========== Main column ========== --}}
    <div class="col-lg-8">

        @include('admin.products._eg-drug')

        {{-- Basic info --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-info-circle me-1"></i> {{ __('products.section_basic') }}</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name_ar">{{ __('products.fields.name_ar') }} <span class="text-danger">*</span></label>
                        <input type="text" id="name_ar" name="name_ar" dir="rtl" class="form-control {{ $err('name_ar') }}" value="{{ $f('name_ar') }}" required>
                        @error('name_ar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_en">{{ __('products.fields.name_en') }} <span class="text-danger">*</span></label>
                        <input type="text" id="name_en" name="name_en" dir="ltr" class="form-control {{ $err('name_en') }}" value="{{ $f('name_en') }}" required>
                        @error('name_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="description_ar">{{ __('products.fields.description_ar') }}</label>
                        <textarea id="description_ar" name="description_ar" dir="rtl" rows="4" class="form-control {{ $err('description_ar') }}">{{ $f('description_ar') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="description_en">{{ __('products.fields.description_en') }}</label>
                        <textarea id="description_en" name="description_en" dir="ltr" rows="4" class="form-control {{ $err('description_en') }}">{{ $f('description_en') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pharmaceutical info --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-capsule me-1"></i> {{ __('products.section_pharma') }}</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="active_ingredient">{{ __('products.fields.active_ingredient') }}</label>
                        <input type="text" id="active_ingredient" name="active_ingredient" dir="ltr" class="form-control {{ $err('active_ingredient') }}" value="{{ $f('active_ingredient') }}" placeholder="Paracetamol">
                        <div class="form-text">{{ __('products.active_ingredient_hint') }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="dosage_form">{{ __('products.fields.dosage_form') }}</label>
                        <input type="text" id="dosage_form" name="dosage_form" dir="ltr" list="dosage-forms" class="form-control {{ $err('dosage_form') }}" value="{{ $f('dosage_form') }}">
                        <datalist id="dosage-forms">
                            @foreach ($dosageForms as $form)<option value="{{ $form }}">@endforeach
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="strength">{{ __('products.fields.strength') }}</label>
                        <input type="text" id="strength" name="strength" dir="ltr" class="form-control {{ $err('strength') }}" value="{{ $f('strength') }}" placeholder="500mg">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="pack_size">{{ __('products.fields.pack_size') }}</label>
                        <input type="text" id="pack_size" name="pack_size" dir="ltr" class="form-control {{ $err('pack_size') }}" value="{{ $f('pack_size') }}" placeholder="24 Tab">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fda_query"><i class="bi bi-file-earmark-medical text-primary"></i> {{ __('products.fields.fda_query') }}</label>
                        <input type="text" id="fda_query" name="fda_query" dir="ltr" maxlength="160" class="form-control {{ $err('fda_query') }}" value="{{ $f('fda_query') }}" placeholder="acetaminophen + caffeine">
                        <div class="form-text">{{ __('products.fda_query_hint') }}</div>
                        @error('fda_query')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Pricing --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-cash-coin me-1"></i> {{ __('products.section_pricing') }}</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="price">{{ __('products.fields.price') }} <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input type="number" step="0.01" min="0" id="price" name="price" dir="ltr" class="form-control {{ $err('price') }}" value="{{ $f('price') }}" required>
                            <span class="input-group-text">{{ __('admin.currency') }}</span>
                            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text official-hint" id="official-hint" data-official="{{ $product->eg_drug_id && (int) old('eg_drug_id', $product->eg_drug_id) === (int) $product->eg_drug_id ? $product->officialPrice() : '' }}"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="sale_price">{{ __('products.fields.sale_price') }}</label>
                        <div class="input-group has-validation">
                            <input type="number" step="0.01" min="0" id="sale_price" name="sale_price" dir="ltr" class="form-control {{ $err('sale_price') }}" value="{{ $f('sale_price') }}">
                            <span class="input-group-text">{{ __('admin.currency') }}</span>
                            @error('sale_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text" id="discount-hint"></div>
                    </div>
                    <div class="col-md-6 ms-auto">
                        <label class="form-label" for="sale_ends_at">{{ __('offers.ends_at') }}</label>
                        <input type="datetime-local" id="sale_ends_at" name="sale_ends_at" dir="ltr" class="form-control {{ $err('sale_ends_at') }}"
                               value="{{ old('sale_ends_at', $product->sale_ends_at?->format('Y-m-d\TH:i')) }}">
                        @error('sale_ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('offers.ends_at_hint') }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stock per branch --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-shop me-1"></i> {{ __('products.section_stock') }}</h5>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 stock-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.branch') }}</th>
                                <th>{{ __('products.fields.stock_quantity') }}</th>
                                <th>{{ __('products.fields.stock_low_stock_threshold') }}</th>
                                <th>{{ __('products.fields.stock_expiry_date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($branches as $branch)
                                @php
                                    $pivot = $stockFor($branch->id);
                                    $qty = old("stock.{$branch->id}.quantity", $pivot?->quantity ?? 0);
                                    $low = old("stock.{$branch->id}.low_stock_threshold", $pivot?->low_stock_threshold ?? 10);
                                    $exp = old("stock.{$branch->id}.expiry_date", $pivot?->expiry_date?->format('Y-m-d'));
                                @endphp
                                <tr>
                                    <td class="fw-semibold text-nowrap">
                                        {{ $branch->name }}
                                        @if ($pivot && $pivot->quantity <= $pivot->low_stock_threshold)
                                            <i class="bi bi-exclamation-triangle-fill text-warning" title="{{ __('admin.low_stock') }}"></i>
                                        @endif
                                    </td>
                                    <td><input type="number" min="0" name="stock[{{ $branch->id }}][quantity]" value="{{ $qty }}" class="form-control form-control-sm {{ $err("stock.{$branch->id}.quantity") }}" dir="ltr"></td>
                                    <td><input type="number" min="0" name="stock[{{ $branch->id }}][low_stock_threshold]" value="{{ $low }}" class="form-control form-control-sm {{ $err("stock.{$branch->id}.low_stock_threshold") }}" dir="ltr"></td>
                                    <td><input type="date" name="stock[{{ $branch->id }}][expiry_date]" value="{{ $exp }}" class="form-control form-control-sm {{ $err("stock.{$branch->id}.expiry_date") }}" dir="ltr"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ========== Side column ========== --}}
    <div class="col-lg-4">

        {{-- Publish --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-toggles me-1"></i> {{ __('products.section_status') }}</h5>
                @foreach (['is_active' => 'success', 'is_featured' => 'warning', 'requires_prescription' => 'info'] as $flag => $color)
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="{{ $flag }}" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="{{ $flag }}" name="{{ $flag }}" value="1" @checked($f($flag))>
                        <label class="form-check-label" for="{{ $flag }}">{{ __('products.fields.'.$flag) }}</label>
                    </div>
                @endforeach
                <div class="form-text">{{ __('products.rx_hint') }}</div>

                <hr>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ $product->exists ? __('products.save_changes') : __('products.save') }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-light w-100 mt-2">{{ __('products.cancel') }}</a>
            </div>
        </div>

        {{-- Organisation --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-diagram-3 me-1"></i> {{ __('products.section_organization') }}</h5>
                <div class="mb-3">
                    <label class="form-label" for="category_id">{{ __('products.fields.category_id') }} <span class="text-danger">*</span></label>
                    <select id="category_id" name="category_id" class="form-select {{ $err('category_id') }}" required>
                        <option value="">{{ __('products.choose') }}</option>
                        @foreach ($categories as $cat)
                            @if ($cat->children->isEmpty())
                                <option value="{{ $cat->id }}" @selected($f('category_id') == $cat->id)>{{ $cat->name }}</option>
                            @else
                                <optgroup label="{{ $cat->name }}">
                                    <option value="{{ $cat->id }}" @selected($f('category_id') == $cat->id)>{{ $cat->name }} ({{ __('products.general') }})</option>
                                    @foreach ($cat->children as $child)
                                        <option value="{{ $child->id }}" @selected($f('category_id') == $child->id)>{{ $child->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="brand_id">{{ __('products.fields.brand_id') }}</label>
                    <select id="brand_id" name="brand_id" class="form-select {{ $err('brand_id') }}">
                        <option value="">{{ __('products.no_brand') }}</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected($f('brand_id') == $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sku">{{ __('products.fields.sku') }}</label>
                    <input type="text" id="sku" name="sku" dir="ltr" class="form-control {{ $err('sku') }}" value="{{ $f('sku') }}">
                    @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ __('products.sku_hint') }}</div>
                </div>
                <div>
                    <label class="form-label" for="barcode">{{ __('products.fields.barcode') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                        <input type="text" id="barcode" name="barcode" dir="ltr" class="form-control {{ $err('barcode') }}" value="{{ $f('barcode') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- اتشرى معاه --}}
        @php
            $picked = old('suggestions')
                ? \App\Models\Product::whereKey(old('suggestions'))->get()->sortBy(fn ($p) => array_search($p->id, old('suggestions')))
                : ($product->exists ? $product->suggestions : collect());
        @endphp
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-bag-plus me-1"></i> {{ __('products.section_suggestions') }}</h5>
                <p class="small text-muted">{{ __('products.suggestions_hint') }}</p>
                <div class="position-relative">
                    <input type="search" class="form-control" id="suggest-search" placeholder="{{ __('products.search_placeholder') }}" autocomplete="off" data-url="{{ route('admin.products.search') }}">
                    <div class="list-group search-results d-none" id="suggest-results"></div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2" id="suggest-list">
                    @foreach ($picked as $sp)
                        <span class="badge text-bg-light border d-inline-flex align-items-center gap-1 p-2" data-id="{{ $sp->id }}">
                            {{ $sp->name }}<input type="hidden" name="suggestions[]" value="{{ $sp->id }}">
                            <button type="button" class="btn-close btn-sm" aria-label="x" data-remove></button>
                        </span>
                    @endforeach
                </div>
                @error('suggestions')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
        @push('scripts')
        <script>
        (() => {
            const input = document.getElementById('suggest-search');
            const box = document.getElementById('suggest-results');
            const list = document.getElementById('suggest-list');
            if (!input) return;
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { box.classList.add('d-none'); return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${input.dataset.url}?q=${encodeURIComponent(q)}`, {headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                    const items = await res.json();
                    box.innerHTML = items.map(p => `<button type="button" class="list-group-item list-group-item-action" data-id="${p.id}" data-name="${esc(p.name)}">${esc(p.name)} <small class="text-muted">${esc(p.sku)}</small></button>`).join('');
                    box.classList.toggle('d-none', !items.length);
                }, 250);
            });
            box.addEventListener('click', (e) => {
                const b = e.target.closest('[data-id]');
                if (!b || list.querySelector(`[data-id="${b.dataset.id}"]`) || list.children.length >= 8) return;
                list.insertAdjacentHTML('beforeend', `<span class="badge text-bg-light border d-inline-flex align-items-center gap-1 p-2" data-id="${b.dataset.id}">${esc(b.dataset.name)}<input type="hidden" name="suggestions[]" value="${b.dataset.id}"><button type="button" class="btn-close btn-sm" aria-label="x" data-remove></button></span>`);
                box.classList.add('d-none');
                input.value = '';
            });
            list.addEventListener('click', (e) => { if (e.target.matches('[data-remove]')) e.target.closest('[data-id]').remove(); });
            document.addEventListener('click', (e) => { if (!e.target.closest('#suggest-results, #suggest-search')) box.classList.add('d-none'); });
        })();
        </script>
        @endpush

        {{-- Images --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-image me-1"></i> {{ __('products.section_images') }}</h5>

                <label class="form-label">{{ __('products.fields.image') }}</label>
                <div class="image-drop mb-2">
                    <img id="image-preview" src="{{ $product->image_url }}" alt="" class="{{ $product->image_url ? '' : 'd-none' }}">
                    <div id="image-placeholder" class="{{ $product->image_url ? 'd-none' : '' }}">
                        <i class="bi bi-cloud-arrow-up fs-2"></i>
                        <div class="small">{{ __('products.image_hint') }}</div>
                    </div>
                </div>
                <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp" class="form-control {{ $err('image') }}">
                @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @if ($product->image)
                    <div class="form-check mt-2">
                        <input type="checkbox" class="form-check-input" name="remove_image" value="1" id="remove_image">
                        <label class="form-check-label small text-danger" for="remove_image">{{ __('products.remove_image') }}</label>
                    </div>
                @endif

                <hr>
                <label class="form-label">{{ __('products.fields.gallery') }}</label>
                @if ($product->exists && $product->images->isNotEmpty())
                    <div class="gallery-grid mb-2">
                        @foreach ($product->images as $img)
                            <label class="gallery-item" title="{{ __('products.remove_image') }}">
                                <img src="{{ $img->url }}" alt="">
                                <input type="checkbox" name="remove_gallery[]" value="{{ $img->id }}" class="form-check-input">
                            </label>
                        @endforeach
                    </div>
                    <div class="form-text mb-2">{{ __('products.gallery_remove_hint') }}</div>
                @endif
                <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control {{ $err('gallery') }} {{ $err('gallery.0') }}">
                @foreach ($errors->get('gallery*') as $messages)
                    @foreach ($messages as $message)<div class="invalid-feedback d-block">{{ $message }}</div>@endforeach
                @endforeach
                <div class="form-text">{{ __('products.gallery_hint') }}</div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // معاينة الصورة قبل الرفع
    const input = document.getElementById('image');
    input?.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;
        const img = document.getElementById('image-preview');
        img.src = URL.createObjectURL(file);
        img.classList.remove('d-none');
        document.getElementById('image-placeholder').classList.add('d-none');
    });

    // نسبة الخصم
    const price = document.getElementById('price');
    const sale = document.getElementById('sale_price');
    const hint = document.getElementById('discount-hint');
    const tpl = @json(__('products.discount_hint'));
    const update = () => {
        const p = parseFloat(price.value), s = parseFloat(sale.value);
        if (p > 0 && s >= 0 && s < p) {
            hint.textContent = tpl.replace(':percent', Math.round((1 - s / p) * 100));
            hint.className = 'form-text text-success';
        } else if (p > 0 && s >= p) {
            hint.textContent = @json(__('products.sale_too_high'));
            hint.className = 'form-text text-danger';
        } else {
            hint.textContent = '';
        }
    };
    price.addEventListener('input', update);

    // السعر الرسمي (دليل الأدوية المصري)
    const off = document.getElementById('official-hint');
    const T_OFF = {{ Js::from(['official' => __('egdrugs.official_hint'), 'above' => __('egdrugs.price_above'), 'below' => __('egdrugs.price_below'), 'equal' => __('egdrugs.price_equal')]) }};
    const showOfficial = () => {
        const o = parseFloat(off.dataset.official), p = parseFloat(price.value);
        if (!o) { off.innerHTML = ''; return; }
        const fmt = (n) => n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        let html = '<i class="bi bi-journal-medical"></i> ' + T_OFF.official.replace(':price', fmt(o));
        if (p > o + 0.004) html += ` · <span class="text-danger fw-semibold">${T_OFF.above.replace(':diff', fmt(p - o))}</span>`;
        else if (p < o - 0.004) html += ` · <span class="text-success">${T_OFF.below.replace(':diff', fmt(o - p))}</span>`;
        else if (p) html += ` · <span class="text-success">${T_OFF.equal}</span>`;
        off.innerHTML = html;
    };
    if (off) {
        price.addEventListener('input', showOfficial);
        off.addEventListener('official:changed', showOfficial);
        showOfficial();
    }
    sale.addEventListener('input', update);
    update();
});
</script>
@endpush
