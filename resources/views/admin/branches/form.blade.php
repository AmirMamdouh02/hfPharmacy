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
                                <span><a href="{{ route('admin.staff.edit', $p) }}" class="fw-semibold">{{ $p->name }}</a>@if ($p->isManager()) <span class="badge bg-primary-subtle text-primary-emphasis ms-1">{{ __('admin.role_manager') }}</span>@endif</span>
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

{{-- مناطق التوصيل (بعد حفظ الفرع) --}}
@if ($branch->exists)
    <div class="card mt-2" id="zones">
        <div class="card-body">
            <h5 class="card-title"><i class="bi bi-geo-alt me-1 text-primary"></i> {{ __('branches.zones') }}</h5>
            <p class="small text-muted">{{ __('branches.zones_hint') }}</p>
            {{-- كل صف ليه فورم برّا الجدول، والحقول مربوطة بيه بـ form="..." (الفورم ما ينفعش يكون جوه <tr>) --}}
            @foreach ($branch->zones as $z)
                <form method="POST" action="{{ route('admin.zones.update', $z) }}" id="zone-form-{{ $z->id }}">@csrf @method('PUT')</form>
                <form method="POST" action="{{ route('admin.zones.destroy', $z) }}" id="zone-del-{{ $z->id }}" onsubmit="return confirm(@js(__('branches.zone_confirm_delete')))">@csrf @method('DELETE')</form>
            @endforeach
            <form method="POST" action="{{ route('admin.zones.store', $branch) }}" id="zone-new">@csrf</form>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>{{ __('branches.zone_name_ar') }}</th><th>{{ __('branches.zone_name_en') }}</th><th style="width: 140px">{{ __('orders.delivery_fee') }}</th><th style="width: 90px">{{ __('admin.status') }}</th><th style="width: 110px"></th></tr></thead>
                    <tbody>
                        @foreach ($branch->zones as $z)
                            @php $f = 'zone-form-'.$z->id; @endphp
                            <tr>
                                <td><input form="{{ $f }}" type="text" name="name_ar" value="{{ $z->name_ar }}" class="form-control form-control-sm" required></td>
                                <td><input form="{{ $f }}" type="text" name="name_en" value="{{ $z->name_en }}" class="form-control form-control-sm" dir="ltr"></td>
                                <td><input form="{{ $f }}" type="number" step="0.01" min="0" name="fee" value="{{ (float) $z->fee }}" class="form-control form-control-sm" dir="ltr" required></td>
                                <td><div class="form-check form-switch"><input form="{{ $f }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($z->is_active)></div></td>
                                <td class="text-nowrap">
                                    <button form="{{ $f }}" class="btn btn-sm btn-primary" title="{{ __('products.save_changes') }}"><i class="bi bi-check2"></i></button>
                                    <button form="zone-del-{{ $z->id }}" class="btn btn-sm btn-outline-danger" title="{{ __('products.delete') }}"><i class="bi bi-trash"></i></button>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="table-light">
                            <td><input form="zone-new" type="text" name="name_ar" class="form-control form-control-sm" placeholder="{{ __('branches.zone_placeholder') }}" required></td>
                            <td><input form="zone-new" type="text" name="name_en" class="form-control form-control-sm" dir="ltr"></td>
                            <td><input form="zone-new" type="number" step="0.01" min="0" name="fee" class="form-control form-control-sm" dir="ltr" value="{{ (float) $branch->delivery_fee }}" required></td>
                            <td></td>
                            <td><button form="zone-new" class="btn btn-sm btn-success w-100"><i class="bi bi-plus-lg"></i> {{ __('branches.zone_add') }}</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
