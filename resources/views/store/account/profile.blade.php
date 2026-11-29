@extends('store.layouts.app')

@section('title', __('account.profile'))

@php $err = fn ($f) => $errors->has($f) ? 'is-invalid' : ''; @endphp

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <h1 class="page-title mb-3"><span class="pt-icon"><i class="bi bi-person"></i></span>{{ __('account.profile') }}</h1>

            {{-- Personal --}}
            <div class="cart-box section-card p-4 mb-4">
                <h5 class="fw-bold text-navy mb-3">{{ __('account.personal_info') }}</h5>
                <form method="POST" action="{{ route('store.account.profile.update') }}" class="row g-3" novalidate>
                    @csrf @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="name">{{ __('staff.fields.name') }}</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" class="form-control {{ $err('name') }}">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="phone">{{ __('staff.fields.phone') }}</label>
                        <input type="tel" name="phone" id="phone" dir="ltr" value="{{ old('phone', $user->phone) }}" class="form-control {{ $err('phone') }}">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="email">{{ __('staff.fields.email') }}</label>
                        <input type="email" name="email" id="email" dir="ltr" value="{{ old('email', $user->email) }}" class="form-control {{ $err('email') }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><button class="btn btn-primary">{{ __('products.save_changes') }}</button></div>
                </form>
            </div>

            {{-- Addresses --}}
            <div class="cart-box section-card p-4 mb-4" id="addresses">
                <h5 class="fw-bold text-navy mb-3">{{ __('customers.addresses') }}</h5>
                <div class="row g-3 mb-3">
                    @forelse ($addresses as $a)
                        <div class="col-md-6">
                            <div class="address-card {{ $a->is_default ? 'is-default' : '' }}">
                                <div class="d-flex justify-content-between">
                                    <strong>{{ $a->label ?: __('orders.address') }}</strong>
                                    @if ($a->is_default)<span class="badge bg-primary">{{ __('customers.default') }}</span>@endif
                                </div>
                                <div class="small text-muted mt-1">{{ $a->toLine() }}</div>
                                <div class="small"><bdi>{{ $a->phone }}</bdi> · {{ $a->recipient_name }}</div>
                                <div class="d-flex gap-2 mt-2">
                                    @unless ($a->is_default)
                                        <form method="POST" action="{{ route('store.account.addresses.default', $a) }}">@csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-primary">{{ __('account.make_default') }}</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('store.account.addresses.destroy', $a) }}" onsubmit="return confirm(@js(__('account.confirm_delete_address')))">@csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-muted small">{{ __('customers.no_addresses') }}</div>
                    @endforelse
                </div>

                <details {{ $errors->hasAny(['new_recipient_name', 'new_phone', 'new_city', 'new_area', 'new_street']) ? 'open' : '' }}>
                    <summary class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-circle"></i> {{ __('checkout.new_address') }}</summary>
                    <form method="POST" action="{{ route('store.account.addresses.store') }}" class="row g-2 mt-2" novalidate>
                        @csrf
                        @foreach ([['recipient_name', 6, $user->name], ['phone', 6, $user->phone], ['city', 4, null], ['area', 4, null], ['label', 4, null], ['street', 12, null], ['building', 4, null], ['floor', 4, null], ['apartment', 4, null], ['landmark', 12, null]] as [$field, $col, $default])
                            <div class="col-sm-{{ $col }}">
                                <label class="form-label small fw-semibold" for="a_{{ $field }}">{{ __('account.address_fields.'.$field) }}</label>
                                <input type="text" name="new_{{ $field }}" id="a_{{ $field }}" value="{{ old('new_'.$field, $default) }}" class="form-control form-control-sm {{ $err('new_'.$field) }}" @if ($field === 'phone') dir="ltr" @endif>
                                @error('new_'.$field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                        <div class="col-12 form-check ms-1">
                            <input class="form-check-input" type="checkbox" name="new_is_default" value="1" id="a_default">
                            <label class="form-check-label small" for="a_default">{{ __('account.make_default') }}</label>
                        </div>
                        <div class="col-12"><button class="btn btn-primary btn-sm">{{ __('account.save_address') }}</button></div>
                    </form>
                </details>
            </div>

            {{-- Password --}}
            <div class="cart-box section-card p-4">
                <h5 class="fw-bold text-navy mb-3">{{ __('account.change_password') }}</h5>
                <form method="POST" action="{{ route('store.account.password.update') }}" class="row g-3" novalidate>
                    @csrf @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="current_password">{{ __('account.current_password') }}</label>
                        <input type="password" name="current_password" id="current_password" dir="ltr" class="form-control {{ $err('current_password') }}" autocomplete="current-password">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="new_password">{{ __('account.new_password') }}</label>
                        <input type="password" name="password" id="new_password" dir="ltr" class="form-control {{ $err('password') }}" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="password_confirmation">{{ __('staff.password_confirm') }}</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" dir="ltr" class="form-control" autocomplete="new-password">
                    </div>
                    <div class="col-12"><button class="btn btn-outline-primary">{{ __('account.change_password') }}</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
