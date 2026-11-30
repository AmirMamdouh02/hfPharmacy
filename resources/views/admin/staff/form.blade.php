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
                            @php $roleIcons = ['pharmacist' => 'bi-capsule', 'manager' => 'bi-person-workspace', 'courier' => 'bi-scooter', 'doctor' => 'bi-heart-pulse', 'admin' => 'bi-shield-lock']; @endphp
                            <div class="btn-group w-100 role-picker" role="group">
                                @foreach ($roles as $r)
                                    <input type="radio" class="btn-check" name="role" id="role-{{ $r }}" value="{{ $r }}" @checked($f('role') === $r) @disabled($isSelf && $r !== 'admin')>
                                    <label class="btn btn-outline-primary" for="role-{{ $r }}"><i class="bi {{ $roleIcons[$r] }}"></i> {{ __('admin.role_'.$r) }}</label>
                                @endforeach
                            </div>
                            @if ($isSelf)<input type="hidden" name="role" value="admin">@endif
                            @error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <div class="form-text" id="role-hint"></div>
                        </div>
                        <div class="col-md-6" id="specialty-group">
                            <label class="form-label" for="specialty">{{ __('staff.fields.specialty') }}</label>
                            <input type="text" id="specialty" name="specialty" maxlength="120" class="form-control {{ $err('specialty') }}" value="{{ $f('specialty') }}" placeholder="{{ __('visits.specialty_placeholder') }}">
                            @error('specialty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6" id="branch-group">
                            <label class="form-label" for="branch_id">{{ __('admin.branch') }} <span class="text-danger" id="branch-req">*</span></label>
                            <select id="branch_id" name="branch_id" class="form-select {{ $err('branch_id') }}" @disabled(! auth()->user()->isAdmin())>
                                <option value="">{{ __('products.choose') }}</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}" @selected($f('branch_id') == $b->id)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @unless (auth()->user()->isAdmin())<div class="form-text">{{ __('staff.branch_locked') }}</div>@endunless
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

            @if ($permissionMap)
                @php
                    $checked = old('permissions', $currentPermissions ?? ($permissionMap[$f('role')]['defaults'] ?? []));
                    $checked = is_array($checked) ? $checked : [];
                    $allGrantable = collect($permissionMap)->pluck('grantable')->flatten()->unique()->all();
                @endphp
                <div class="card" id="perm-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h5 class="card-title mb-0"><i class="bi bi-ui-checks-grid me-1 text-primary"></i> {{ __('staff.permissions') }}</h5>
                            <button type="button" class="btn btn-sm btn-light" id="perm-defaults"><i class="bi bi-arrow-repeat"></i> {{ __('staff.perm_reset') }}</button>
                        </div>
                        <p class="small text-muted mt-1">{{ __('staff.permissions_hint') }}</p><input type="hidden" name="permissions_sent" value="1">
                        <div class="perm-grid">
                            @foreach (\App\Support\Permissions::ALL as $key => $icon)
                                @continue(! in_array($key, $allGrantable, true))
                                <label class="perm-item" data-perm="{{ $key }}">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $checked, true))>
                                    <span class="perm-icon"><i class="bi {{ $icon }}"></i></span>
                                    <span class="perm-text">
                                        <strong>{{ __('staff.perm.'.$key) }}</strong>
                                        <small>{{ __('staff.perm_hint.'.$key) }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('permissions')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        @error('permissions.*')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endif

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
    const hints = {{ Js::from(['admin' => __('staff.hint_admin'), 'manager' => __('staff.hint_manager'), 'pharmacist' => __('staff.hint_pharmacist'), 'courier' => __('staff.hint_courier'), 'doctor' => __('staff.hint_doctor')]) }};
    const permMap = {{ Js::from($permissionMap) }};
    const card = document.getElementById('perm-card');
    let lastRole = null;
    const role = () => (form.querySelector('[name=role]:checked') || form.querySelector('input[type=hidden][name=role]'))?.value;
    const applyDefaults = r => card?.querySelectorAll('[name="permissions[]"]').forEach(c => { c.checked = (permMap[r]?.defaults || []).includes(c.value); });
    const update = () => {
        const r = role();
        document.getElementById('branch-group').classList.toggle('d-none', !['pharmacist', 'manager', 'courier', 'doctor'].includes(r));
        document.getElementById('branch-req').classList.toggle('d-none', r === 'doctor');
        document.getElementById('specialty-group').classList.toggle('d-none', r !== 'doctor');
        document.getElementById('role-hint').textContent = hints[r] || '';
        if (card) {
            const map = permMap[r];
            card.classList.toggle('d-none', !map);
            card.querySelectorAll('.perm-item').forEach(item => {
                const ok = !!map && map.grantable.includes(item.dataset.perm);
                item.classList.toggle('d-none', !ok);
                item.querySelector('input').disabled = !ok;
            });
            // تغيير الدور بيرجّع الصلاحيات الافتراضية للدور الجديد
            if (lastRole && lastRole !== r && map) applyDefaults(r);
        }
        lastRole = r;
    };
    document.getElementById('perm-defaults')?.addEventListener('click', () => applyDefaults(role()));
    form.querySelectorAll('[name=role]').forEach(r => r.addEventListener('change', update));
    update();
});
</script>
@endpush
