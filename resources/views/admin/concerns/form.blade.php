@extends('admin.layouts.app')

@section('title', $concern->exists ? __('guide.edit') : __('guide.new'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.concerns.index') }}">{{ __('guide.admin_title') }}</a></li>
    <li class="breadcrumb-item active">{{ $concern->exists ? __('guide.edit') : __('guide.new') }}</li>
@endsection

@section('actions')
    @if ($concern->exists && $concern->is_active)
        <a href="{{ route('store.guide.show', $concern->slug) }}" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right"></i> {{ __('blog.view_on_site') }}</a>
    @endif
@endsection

@php
    $err = fn ($f) => $errors->has($f) ? 'is-invalid' : '';
    $f = fn ($k, $d = null) => old($k, $concern->getAttribute($k) ?? $d);
    $picked = old('products')
        ? \App\Models\Product::whereKey(old('products'))->get()->sortBy(fn ($p) => array_search($p->id, old('products')))
        : ($concern->exists ? $concern->products : collect());
@endphp

@section('content')
<form method="POST" action="{{ $concern->exists ? route('admin.concerns.update', $concern) : route('admin.concerns.store') }}" novalidate>
    @csrf
    @if ($concern->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <ul class="nav nav-pills mt-3 mb-3" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#lang-ar" type="button">العربي</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#lang-en" type="button">English</button></li>
                    </ul>
                    <div class="tab-content">
                        @foreach (['ar' => 'rtl', 'en' => 'ltr'] as $l => $dir)
                            <div class="tab-pane fade {{ $l === 'ar' ? 'show active' : '' }}" id="lang-{{ $l }}">
                                <div class="mb-3">
                                    <label class="form-label" for="name_{{ $l }}">{{ __('guide.fields.name_'.$l) }} @if ($l === 'ar')<span class="text-danger">*</span>@endif</label>
                                    <input type="text" id="name_{{ $l }}" name="name_{{ $l }}" dir="{{ $dir }}" class="form-control form-control-lg {{ $err('name_'.$l) }}" value="{{ $f('name_'.$l) }}" maxlength="120">
                                    @error('name_'.$l)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="summary_{{ $l }}">{{ __('guide.fields.summary_'.$l) }}</label>
                                    <textarea id="summary_{{ $l }}" name="summary_{{ $l }}" dir="{{ $dir }}" rows="2" maxlength="300" class="form-control {{ $err('summary_'.$l) }}">{{ $f('summary_'.$l) }}</textarea>
                                    @error('summary_'.$l)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-1">
                                    <label class="form-label" for="body_{{ $l }}">{{ __('guide.fields.body_'.$l) }}</label>
                                    <textarea id="body_{{ $l }}" name="body_{{ $l }}" dir="{{ $dir }}" rows="16" class="form-control font-monospace {{ $err('body_'.$l) }}" style="font-size: 14px">{{ $f('body_'.$l) }}</textarea>
                                    @error('body_'.$l)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-text mb-3"><i class="bi bi-markdown"></i> {{ __('guide.body_hint') }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- المنتجات المقترحة --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-bag-heart me-1"></i> {{ __('guide.products') }}</h5>
                    <p class="small text-muted">{{ __('guide.products_hint') }}</p>
                    <div class="position-relative">
                        <input type="search" class="form-control" id="concern-search" placeholder="{{ __('products.search_placeholder') }}" autocomplete="off" data-url="{{ route('admin.products.search') }}">
                        <div class="list-group search-results d-none" id="concern-results"></div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2" id="concern-list">
                        @foreach ($picked as $sp)
                            <span class="badge text-bg-light border d-inline-flex align-items-center gap-1 p-2" data-id="{{ $sp->id }}">
                                {{ $sp->name }}<input type="hidden" name="products[]" value="{{ $sp->id }}">
                                <button type="button" class="btn-close btn-sm" aria-label="x" data-remove></button>
                            </span>
                        @endforeach
                    </div>
                    @error('products')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('products.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-send me-1 text-primary"></i> {{ __('blog.publish') }}</h5>
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked($f('is_active'))>
                        <label class="form-check-label" for="is_active">{{ __('guide.fields.is_active') }}</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="sort_order">{{ __('guide.fields.sort_order') }}</label>
                        <input type="number" min="0" id="sort_order" name="sort_order" class="form-control {{ $err('sort_order') }}" value="{{ $f('sort_order', 0) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="post_category">{{ __('guide.fields.post_category') }}</label>
                        <select id="post_category" name="post_category" class="form-select">
                            <option value="">—</option>
                            @foreach (\App\Models\Post::CATEGORIES as $key => $icon)
                                <option value="{{ $key }}" @selected($f('post_category') === $key)>{{ __('blog.categories.'.$key) }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">{{ __('guide.post_category_hint') }}</div>
                    </div>
                    @if ($concern->exists)
                        <div class="mb-3">
                            <label class="form-label" for="slug">{{ __('blog.fields.slug') }}</label>
                            <input type="text" id="slug" name="slug" dir="ltr" class="form-control {{ $err('slug') }}" value="{{ old('slug', $concern->slug) }}">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif
                    <button class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ __('products.save_changes') }}</button>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-emoji-smile me-1 text-primary"></i> {{ __('guide.fields.icon') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach (\App\Models\HealthConcern::ICONS as $icon)
                            <label class="m-0">
                                <input type="radio" class="btn-check" name="icon" value="{{ $icon }}" id="icon-{{ $icon }}" @checked($f('icon', 'bi-heart-pulse') === $icon)>
                                <span class="btn btn-outline-primary fs-5 px-2 py-1" title="{{ $icon }}"><i class="bi {{ $icon }}"></i></span>
                            </label>
                        @endforeach
                    </div>
                    @error('icon')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
</form>

@if ($concern->exists)
    <form method="POST" action="{{ route('admin.concerns.destroy', $concern) }}" onsubmit="return confirm(@js(__('guide.confirm_delete')))" class="text-end">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> {{ __('products.delete') }}</button>
    </form>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('concern-search');
    const box = document.getElementById('concern-results');
    const list = document.getElementById('concern-list');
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
        if (!b || list.querySelector(`[data-id="${b.dataset.id}"]`) || list.children.length >= 24) return;
        list.insertAdjacentHTML('beforeend', `<span class="badge text-bg-light border d-inline-flex align-items-center gap-1 p-2" data-id="${b.dataset.id}">${esc(b.dataset.name)}<input type="hidden" name="products[]" value="${b.dataset.id}"><button type="button" class="btn-close btn-sm" aria-label="x" data-remove></button></span>`);
        box.classList.add('d-none');
        input.value = '';
    });
    list.addEventListener('click', (e) => { if (e.target.matches('[data-remove]')) e.target.closest('[data-id]').remove(); });
    document.addEventListener('click', (e) => { if (!e.target.closest('#concern-results, #concern-search')) box.classList.add('d-none'); });
})();
</script>
@endpush
