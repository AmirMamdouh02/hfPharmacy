@extends('store.layouts.app')

@section('title', __('account.register_title'))

@php $err = fn ($f) => $errors->has($f) ? 'is-invalid' : ''; @endphp

@section('content')
<div class="container py-4 py-lg-5">
<div class="auth-split">
    @include('store.partials.auth-perks')
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="auth-icon"><i class="bi bi-person-plus"></i></span>
            <h1 class="h4 fw-bold text-navy mt-2 mb-1">{{ __('account.register_title') }}</h1>
            <p class="text-muted small">{{ __('account.register_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('store.register.store') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="name">{{ __('staff.fields.name') }}</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control {{ $err('name') }}" autocomplete="name" required autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="phone">{{ __('staff.fields.phone') }}</label>
                <input type="tel" id="phone" name="phone" dir="ltr" value="{{ old('phone') }}" class="form-control {{ $err('phone') }}" placeholder="01xxxxxxxxx" autocomplete="tel" inputmode="numeric" required>
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">{{ __('account.phone_hint') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="email">{{ __('staff.fields.email') }} <span class="text-muted fw-normal small">({{ __('account.optional') }})</span></label>
                <input type="email" id="email" name="email" dir="ltr" value="{{ old('email') }}" class="form-control {{ $err('email') }}" autocomplete="email">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-2 mb-3">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="password">{{ __('staff.fields.password') }}</label>
                    <input type="password" id="password" name="password" dir="ltr" class="form-control {{ $err('password') }}" autocomplete="new-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="password_confirmation">{{ __('staff.password_confirm') }}</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" dir="ltr" class="form-control" autocomplete="new-password" required>
                </div>
                <div class="col-12 form-text">{{ __('staff.password_hint') }}</div>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input {{ $err('terms') }}" type="checkbox" name="terms" value="1" id="terms" @checked(old('terms'))>
                <label class="form-check-label small" for="terms">{{ __('account.terms_text') }}
                    (<a href="{{ route('store.page', 'terms') }}" target="_blank">{{ __('pages.terms') }}</a> · <a href="{{ route('store.page', 'privacy') }}" target="_blank">{{ __('pages.privacy') }}</a>)</label>
                @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary btn-lg w-100">{{ __('account.register_btn') }}</button>
        </form>

        <div class="text-center mt-4 small">
            {{ __('account.have_account') }} <a href="{{ route('store.login') }}" class="fw-bold">{{ __('account.login_btn') }}</a>
        </div>
    </div>
</div>
</div>
@endsection
