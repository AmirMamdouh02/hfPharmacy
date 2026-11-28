@extends('admin.layouts.app')

@section('title', $branch->exists ? __('branches.edit').': '.$branch->name : __('branches.add'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.branches.index') }}">{{ __('branches.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $branch->exists ? $branch->name : __('branches.add') }}</li>
@endsection

@php
    $f = fn (string $field, $default = null) => old($field, $branch->{$field} ?? $default);
    $err = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    $input = function (string $field, string $dir = 'ltr', string $type = 'text', bool $required = false, ?string $placeholder = null) use ($f, $err) {
        return '<label class="form-label" for="'.$field.'">'.e(__('branches.fields.'.$field)).($required ? ' <span class="text-danger">*</span>' : '').'</label>'
            .'<input type="'.$type.'" id="'.$field.'" name="'.$field.'" dir="'.$dir.'" class="form-control '.$err($field).'" value="'.e($f($field)).'"'
            .($type === 'number' ? ' step="any"' : '').($placeholder ? ' placeholder="'.e($placeholder).'"' : '').'>'
            .($err($field) ? '<div class="invalid-feedback">'.e(session('errors')->first($field)).'</div>' : '');
    };
@endphp

@section('content')
<form method="POST" action="{{ $branch->exists ? route('admin.branches.update', $branch) : route('admin.branches.store') }}" novalidate>
    @csrf
    @if ($branch->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-shop me-1 text-primary"></i> {{ __('branches.section_info') }}</h5>
                    <div class="row g-3">
                        <div class="col-md-6">{!! $input('name_ar', 'rtl', 'text', true) !!}</div>
                        <div class="col-md-6">{!! $input('name_en', 'ltr', 'text', true) !!}</div>
                        <div class="col-md-6">{!! $input('city_ar', 'rtl', 'text', true) !!}</div>
                        <div class="col-md-6">{!! $input('city_en', 'ltr', 'text', true) !!}</div>
                        <div class="col-md-6">{!! $input('address_ar', 'rtl', 'text', true) !!}</div>
                        <div class="col-md-6">{!! $input('address_en', 'ltr', 'text', true) !!}</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-telephone me-1 text-primary"></i> {{ __('branches.section_contact') }}</h5>
                    <div class="row g-3">
                        <div class="col-md-4">{!! $input('phone', 'ltr', 'text', false, '02xxxxxxxx') !!}</div>
                        <div class="col-md-4">{!! $input('whatsapp', 'ltr', 'text', false, '01xxxxxxxxx') !!}</div>
                        <div class="col-md-4">{!! $input('working_hours', 'ltr', 'text', false, '24/7 — 09:00 - 03:00') !!}</div>
                        <div class="col-md-4">
                            <label class="form-label" for="delivery_fee">{{ __('branches.fields.delivery_fee') }}</label>
                            <div class="input-group has-validation">
                                <input type="number" step="0.01" min="0" id="delivery_fee" name="delivery_fee" dir="ltr" class="form-control {{ $err('delivery_fee') }}" value="{{ $f('delivery_fee') }}">
                                <span class="input-group-text">{{ __('admin.currency') }}</span>
                                @error('delivery_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">{!! $input('latitude', 'ltr', 'number', false, '30.0444') !!}</div>
                        <div class="col-md-4">{!! $input('longitude', 'ltr', 'number', false, '31.2357') !!}</div>
                        <div class="col-12"><div class="form-text"><i class="bi bi-info-circle"></i> {{ __('branches.coords_hint') }}</div></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-toggles me-1 text-primary"></i> {{ __('products.section_status') }}</h5>
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked($f('is_active'))>
                        <label class="form-check-label" for="is_active">{{ __('branches.fields.is_active') }}</label>
                    </div>
                    <div class="form-text mb-3">{{ __('branches.active_hint') }}</div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ $branch->exists ? __('products.save_changes') : __('branches.save') }}</button>
                    <a href="{{ route('admin.branches.index') }}" class="btn btn-light w-100 mt-2">{{ __('products.cancel') }}</a>
                </div>
            </div>

            @if ($branch->exists)
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-person-badge me-1 text-primary"></i> {{ __('branches.pharmacists') }}</h5>
                        @forelse ($branch->pharmacists as $p)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                <a href="{{ route('admin.staff.edit', $p) }}" class="fw-semibold">{{ $p->name }}</a>
                                <span class="badge bg-{{ $p->is_active ? 'success' : 'secondary' }}">{{ __($p->is_active ? 'customers.active' : 'staff.disabled') }}</span>
                            </div>
                        @empty
                            <p class="text-muted small mb-2">{{ __('branches.no_pharmacists') }}</p>
                        @endforelse
                        <a href="{{ route('admin.staff.create', ['branch_id' => $branch->id]) }}" class="btn btn-sm btn-outline-primary w-100 mt-2"><i class="bi bi-person-plus"></i> {{ __('staff.add') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</form>
@endsection
