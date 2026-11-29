@extends('store.layouts.app')

@section('title', __('account.login_title'))

@section('content')
<div class="container py-4 py-lg-5">
<div class="auth-split">
    @include('store.partials.auth-perks')
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="auth-icon"><i class="bi bi-person-circle"></i></span>
            <h1 class="h4 fw-bold text-navy mt-2 mb-1">{{ __('account.login_title') }}</h1>
            <p class="text-muted small">{{ __('account.login_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('store.login.store') }}" novalidate>
            @csrf
            @error('login')
                <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
            @enderror

            <div class="mb-3">
                <label class="form-label fw-semibold" for="login">{{ __('account.login_field') }}</label>
                <input type="text" id="login" name="login" dir="ltr" value="{{ old('login') }}" class="form-control form-control-lg @error('login') is-invalid @enderror" placeholder="01xxxxxxxxx" autocomplete="username" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">{{ __('staff.fields.password') }}</label>
                <input type="password" id="password" name="password" dir="ltr" class="form-control form-control-lg @error('password') is-invalid @enderror" autocomplete="current-password" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                    <label class="form-check-label" for="remember">{{ __('admin.auth_remember') }}</label>
                </div>
                <a href="{{ route('store.password.forgot') }}" class="small">{{ __('reset.forgot_link') }}</a>
            </div>
            <button class="btn btn-primary btn-lg w-100">{{ __('account.login_btn') }}</button>
        </form>

        <div class="text-center mt-4 small">
            {{ __('account.no_account') }} <a href="{{ route('store.register') }}" class="fw-bold">{{ __('account.register_now') }}</a>
        </div>
    </div>
</div>
</div>
@endsection
