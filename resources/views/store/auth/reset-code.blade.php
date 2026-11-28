@extends('store.layouts.app')

@section('title', __('reset.title'))

@section('content')
<div class="container py-5">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="auth-icon"><i class="bi bi-phone"></i></span>
            <h1 class="h4 fw-bold text-navy mt-2 mb-1">{{ __('reset.enter_code') }}</h1>
            <p class="text-muted small">{{ __('reset.code_hint', ['phone' => substr($phone, 0, 3).'*****'.substr($phone, -3)]) }}</p>
        </div>
        <form method="POST" action="{{ route('store.password.code.reset') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="code">{{ __('reset.code') }}</label>
                <input type="text" id="code" name="code" dir="ltr" inputmode="numeric" maxlength="6" autocomplete="one-time-code" value="{{ old('code') }}"
                       class="form-control form-control-lg text-center fw-bold code-input @error('code') is-invalid @enderror" required autofocus>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">{{ __('account.new_password') }}</label>
                <input type="password" id="password" name="password" dir="ltr" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">{{ __('staff.password_hint') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password_confirmation">{{ __('staff.password_confirm') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" dir="ltr" class="form-control" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary btn-lg w-100">{{ __('reset.save') }}</button>
        </form>
        <div class="text-center mt-3 small">{{ __('reset.no_code') }} <a href="{{ route('store.password.forgot') }}">{{ __('reset.resend') }}</a></div>
    </div>
</div>
@endsection
