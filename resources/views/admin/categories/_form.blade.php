@php
    $f = fn (string $field, $default = null) => old($field, $category->{$field} ?? $default);
    $err = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<div class="mb-3">
    <label class="form-label" for="name_ar">{{ __('catalog.fields.name_ar') }} <span class="text-danger">*</span></label>
    <input type="text" id="name_ar" name="name_ar" dir="rtl" class="form-control {{ $err('name_ar') }}" value="{{ $f('name_ar') }}" required>
    @error('name_ar')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="name_en">{{ __('catalog.fields.name_en') }} <span class="text-danger">*</span></label>
    <input type="text" id="name_en" name="name_en" dir="ltr" class="form-control {{ $err('name_en') }}" value="{{ $f('name_en') }}" required>
    @error('name_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="parent_id">{{ __('catalog.fields.parent_id') }}</label>
    <select id="parent_id" name="parent_id" class="form-select {{ $err('parent_id') }}"
            @disabled($category->exists && $category->children()->exists())>
        <option value="">{{ __('catalog.categories.no_parent') }}</option>
        @foreach ($parents as $parent)
            <option value="{{ $parent->id }}" @selected($f('parent_id') == $parent->id)>{{ $parent->name }}</option>
        @endforeach
    </select>
    @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($category->exists && $category->children()->exists())
        <div class="form-text">{{ __('catalog.categories.parent_locked') }}</div>
    @endif
</div>

<div class="row g-2 mb-3">
    <div class="col-8">
        <label class="form-label" for="icon">{{ __('catalog.fields.icon') }}</label>
        <div class="input-group has-validation">
            <span class="input-group-text icon-preview"><i id="icon-preview" class="bi {{ $f('icon') ?: 'bi-question-circle' }}"></i></span>
            <input type="text" id="icon" name="icon" dir="ltr" list="icon-list" class="form-control {{ $err('icon') }}" value="{{ $f('icon') }}" placeholder="bi-capsule">
            @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <datalist id="icon-list">
            @foreach ($icons as $icon)<option value="{{ $icon }}">@endforeach
        </datalist>
    </div>
    <div class="col-4">
        <label class="form-label" for="sort_order">{{ __('catalog.fields.sort_order') }}</label>
        <input type="number" min="0" id="sort_order" name="sort_order" dir="ltr" class="form-control {{ $err('sort_order') }}" value="{{ $f('sort_order', 0) }}">
    </div>
    <div class="col-12">
        <div class="icon-picker">
            @foreach ($icons as $icon)
                <button type="button" class="btn btn-sm btn-light" data-icon="{{ $icon }}" title="{{ $icon }}"><i class="bi {{ $icon }}"></i></button>
            @endforeach
        </div>
    </div>
</div>

@php
    $globalRate = \App\Services\Loyalty::pointsPerEgp();
    $parentRate = $category->parent?->points_per_egp;
    $fmtRate = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp
<div class="mb-3 points-rate-field">
    <label class="form-label" for="points_per_egp"><i class="bi bi-stars text-warning"></i> {{ __('catalog.fields.points_per_egp') }}</label>
    <div class="input-group has-validation">
        <input type="number" step="0.01" min="0" max="100" id="points_per_egp" name="points_per_egp" dir="ltr" class="form-control {{ $err('points_per_egp') }}"
               value="{{ $f('points_per_egp') !== null ? $fmtRate($f('points_per_egp')) : '' }}"
               placeholder="{{ $fmtRate($parentRate ?? $globalRate) }}">
        <span class="input-group-text">{{ __('catalog.points_unit') }}</span>
        @error('points_per_egp')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="form-text">
        {{ __('catalog.points_hint', ['rate' => $fmtRate($parentRate ?? $globalRate)]) }}
        {{ $parentRate !== null ? __('catalog.points_from_parent') : __('catalog.points_from_settings') }}
    </div>
</div>

<div class="mb-3">
    <label class="form-label" for="image">{{ __('catalog.fields.image') }}</label>
    @if ($category->image_url)
        <div class="d-flex align-items-center gap-2 mb-2">
            <img src="{{ $category->image_url }}" alt="" class="product-thumb-img">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="remove_image" value="1" id="remove_image">
                <label class="form-check-label small text-danger" for="remove_image">{{ __('products.remove_image') }}</label>
            </div>
        </div>
    @endif
    <input type="file" id="image" name="image" accept="image/*" class="form-control {{ $err('image') }}">
    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="form-check form-switch mb-3">
    <input type="hidden" name="is_active" value="0">
    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked($f('is_active'))>
    <label class="form-check-label" for="is_active">{{ __('catalog.fields.is_active') }}</label>
</div>

<button type="submit" class="btn btn-primary w-100">
    <i class="bi bi-check2-circle"></i> {{ $category->exists ? __('products.save_changes') : __('catalog.categories.add') }}
</button>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('icon');
    const preview = document.getElementById('icon-preview');
    const sync = () => preview.className = 'bi ' + (/^bi-[a-z0-9-]+$/.test(input.value.trim()) ? input.value.trim() : 'bi-question-circle');
    input.addEventListener('input', sync);
    document.querySelectorAll('.icon-picker [data-icon]').forEach(btn => btn.addEventListener('click', () => {
        input.value = btn.dataset.icon;
        sync();
    }));
});
</script>
@endpush
