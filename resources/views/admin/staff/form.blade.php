@extends('admin.layouts.app')

@section('title', $member->exists ? __('staff.edit').': '.$member->name : __('staff.add'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.staff.index') }}">{{ __('staff.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $member->exists ? $member->name : __('staff.add') }}</li>
@endsection

@php
    $f = fn (string $field, $default = null) => old($field, $member->{$field} ?? $default);
    $err = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    $isSelf = $member->exists && $member->is(auth()->user());
@endphp

@section('content')
<form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}" novalidate id="staff-form">
    @csrf
    @if ($member->exists) @method('PUT') @endif

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person-badge me-1 text-primary"></i> {{ __('staff.section_account') }}</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">{{ __('staff.fields.name') }} <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" class="form-control {{ $err('name') }}" value="{{ $f('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">{{ __('staff.fields.email') }} <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" dir="ltr" class="form-control {{ $err('email') }}" value="{{ $f('email') }}" autocomplete="off" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">{{ __('staff.fields.phone') }}</label>
                            <input type="text" id="phone" name="phone" dir="ltr" class="form-control {{ $err('phone') }}" value="{{ $f('phone') }}" placeholder="01xxxxxxxxx">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('staff.phone_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">{{ __('staff.fields.role') }}</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="role" id="role-pharmacist" value="pharmacist" @checked($f('role') === 'pharmacist') @disabled($isSelf)>
                                <label class="btn btn-outline-primary" for="role-pharmacist"><i class="bi bi-capsule"></i> {{ __('admin.role_pharmacist') }}</label>
                                <input type="radio" class="btn-check" name="role" id="role-courier" value="courier" @checked($f('role') === 'courier') @disabled($isSelf)>
                                <label class="btn btn-outline-primary" for="role-courier"><i class="bi bi-scooter"></i> {{ __('admin.role_courier') }}</label>
                                <input type="radio" class="btn-check" name="role" id="role-admin" value="admin" @checked($f('role') === 'admin')>
                                <label class="btn btn-outline-primary" for="role-admin"><i class="bi bi-shield-lock"></i> {{ __('admin.role_admin') }}</label>
                            </div>
                            @if ($isSelf)<input type="hidden" name="role" value="admin">@endif
                            @error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <div class="form-text" id="role-hint"></div>
                        </div>
                        <div class="col-md-6" id="branch-group">
                            <label class="form-label" for="branch_id">{{ __('admin.branch') }} <span class="text-danger">*</span></label>
                            <select id="branch_id" name="branch_id" class="form-select {{ $err('branch_id') }}">
                                <option value="">{{ __('products.choose') }}</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}" @selected($f('branch_id') == $b->id)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="is_active" value="{{ $isSelf ? 1 : 0 }}">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked($f('is_active')) @disabled($isSelf)>
                                <label class="form-check-label" for="is_active">{{ __('staff.fields.is_active') }}</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-key me-1 text-primary"></i> {{ __('staff.fields.password') }}</h5>
                    @if ($member->exists)<p class="small text-muted">{{ __('staff.password_keep') }}</p>@endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="password">{{ __('staff.fields.password') }} @unless ($member->exists)<span class="text-danger">*</span>@endunless</label>
                            <input type="password" id="password" name="password" dir="ltr" class="form-control {{ $err('password') }}" autocomplete="new-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('staff.password_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation">{{ __('staff.password_confirm') }}</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" dir="ltr" class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle"></i> {{ $member->exists ? __('products.save_changes') : __('staff.save') }}</button>
                <a href="{{ route('admin.staff.index') }}" class="btn btn-light">{{ __('products.cancel') }}</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('staff-form');
    const hints = @json(['admin' => __('staff.hint_admin'), 'pharmacist' => __('staff.hint_pharmacist'), 'courier' => __('staff.hint_courier')]);
    const update = () => {
        const role = (form.querySelector('[name=role]:checked') || form.querySelector('input[type=hidden][name=role]'))?.value;
        document.getElementById('branch-group').classList.toggle('d-none', role !== 'pharmacist' && role !== 'courier');
        document.getElementById('role-hint').textContent = hints[role] || '';
    };
    form.querySelectorAll('[name=role]').forEach(r => r.addEventListener('change', update));
    update();
});
</script>
@endpush
