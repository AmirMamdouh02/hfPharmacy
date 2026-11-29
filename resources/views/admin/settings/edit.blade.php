@extends('admin.layouts.app')

@section('title', __('settings.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('settings.title') }}</li>
@endsection

@php
    $icons = ['general' => 'bi-shop-window', 'contact' => 'bi-telephone', 'orders' => 'bi-cart-gear', 'social' => 'bi-share', 'seo' => 'bi-google', 'loyalty' => 'bi-stars'];
    $val = fn (string $key) => old($key, $values[$key]);
    $dirFor = fn (string $key, string $type) => str_ends_with($key, '_ar') ? 'rtl' : ($type === 'text' && ! str_ends_with($key, '_en') && ! in_array($key, ['hotline', 'whatsapp'], true) ? 'auto' : 'ltr');
@endphp

@section('content')
@if ($values['payment_online'] === '1' && ! \App\Services\Payments\Paymob::configured())
    <div class="alert alert-warning d-flex gap-2"><i class="bi bi-exclamation-triangle"></i> {{ __('payments.not_configured') }}</div>
@endif
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate>
    @csrf @method('PUT')

    <div class="row">
        <div class="col-lg-3">
            <div class="card settings-nav sticky-lg-top" style="top: 80px">
                <div class="card-body py-3">
                    <nav class="nav flex-column">
                        @foreach ($groups as $group => $fields)
                            <a class="nav-link" href="#group-{{ $group }}"><i class="bi {{ $icons[$group] }} me-2"></i>{{ __('settings.group_'.$group) }}</a>
                        @endforeach
                    </nav>
                    <hr>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ __('settings.save') }}</button>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            @foreach ($groups as $group => $fields)
                <div class="card" id="group-{{ $group }}">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi {{ $icons[$group] }} me-1 text-primary"></i> {{ __('settings.group_'.$group) }}</h5>
                        @if (__('settings.hint_'.$group) !== 'settings.hint_'.$group)
                            <p class="small text-muted">{{ __('settings.hint_'.$group) }}</p>
                        @endif

                        <div class="row g-3">
                            @if ($group === 'general')
                                <div class="col-12">
                                    <label class="form-label">{{ __('settings.fields.store_logo') }}</label>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="logo-drop" style="width: 160px; height: 90px">
                                            <img id="logo-preview" src="{{ $logoUrl }}" alt="" class="{{ $logoUrl ? '' : 'd-none' }}">
                                            <i id="logo-placeholder" class="bi bi-image fs-2 {{ $logoUrl ? 'd-none' : '' }}"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <input type="file" name="store_logo" id="store_logo" accept="image/*" class="form-control @error('store_logo') is-invalid @enderror">
                                            @error('store_logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            <div class="form-text">{{ __('settings.logo_hint') }}</div>
                                            @if ($logoUrl)
                                                <div class="form-check mt-1">
                                                    <input type="checkbox" class="form-check-input" name="remove_store_logo" value="1" id="remove_store_logo">
                                                    <label class="form-check-label small text-danger" for="remove_store_logo">{{ __('products.remove_image') }}</label>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @foreach ($fields as $key => [$type])
                                @if ($type === 'bool')
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="{{ $key }}" value="0">
                                            <input class="form-check-input @error($key) is-invalid @enderror" type="checkbox" role="switch" id="{{ $key }}" name="{{ $key }}" value="1" @checked($val($key))>
                                            <label class="form-check-label" for="{{ $key }}">{{ __('settings.fields.'.$key) }}</label>
                                            @error($key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                @else
                                    <div class="col-md-6">
                                        <label class="form-label" for="{{ $key }}">{{ __('settings.fields.'.$key) }}</label>
                                        <div class="input-group has-validation">
                                            <input type="{{ in_array($type, ['money', 'number'], true) ? 'number' : $type }}"
                                                   @if ($type === 'money') step="0.01" min="0" @elseif ($type === 'number') step="1" min="0" @endif
                                                   id="{{ $key }}" name="{{ $key }}" dir="{{ $dirFor($key, $type) }}"
                                                   class="form-control @error($key) is-invalid @enderror" value="{{ $val($key) }}"
                                                   @if ($type === 'url') placeholder="https://" @endif>
                                            @if ($type === 'money')<span class="input-group-text">{{ __('admin.currency') }}</span>@endif
                                            @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        @if (__('settings.help.'.$key) !== 'settings.help.'.$key)
                                            <div class="form-text">{{ __('settings.help.'.$key) }}</div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="d-lg-none mb-4">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ __('settings.save') }}</button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('store_logo').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const img = document.getElementById('logo-preview');
    img.src = URL.createObjectURL(file);
    img.classList.remove('d-none');
    document.getElementById('logo-placeholder').classList.add('d-none');
});
</script>
@endpush
