@php
    $f = fn (string $field, $default = null) => old($field, $brand->{$field} ?? $default);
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
    <label class="form-label" for="logo">{{ __('catalog.fields.logo') }}</label>
    <div class="logo-drop mb-2">
        <img id="logo-preview" src="{{ $brand->logo_url }}" alt="" class="{{ $brand->logo_url ? '' : 'd-none' }}">
        <div id="logo-placeholder" class="{{ $brand->logo_url ? 'd-none' : '' }} small"><i class="bi bi-image fs-3 d-block"></i>{{ __('products.image_hint') }}</div>
    </div>
    <input type="file" id="logo" name="logo" accept="image/*" class="form-control {{ $err('logo') }}">
    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($brand->logo)
        <div class="form-check mt-2">
            <input type="checkbox" class="form-check-input" name="remove_logo" value="1" id="remove_logo">
            <label class="form-check-label small text-danger" for="remove_logo">{{ __('products.remove_image') }}</label>
        </div>
    @endif
</div>

<div class="form-check form-switch mb-3">
    <input type="hidden" name="is_active" value="0">
    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked($f('is_active'))>
    <label class="form-check-label" for="is_active">{{ __('catalog.fields.is_active') }}</label>
</div>

<button type="submit" class="btn btn-primary w-100">
    <i class="bi bi-check2-circle"></i> {{ $brand->exists ? __('products.save_changes') : __('catalog.brands.add') }}
</button>

@push('scripts')
<script>
document.getElementById('logo').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const img = document.getElementById('logo-preview');
    img.src = URL.createObjectURL(file);
    img.classList.remove('d-none');
    document.getElementById('logo-placeholder').classList.add('d-none');
});
</script>
@endpush
