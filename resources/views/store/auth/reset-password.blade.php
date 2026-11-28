@extends('store.layouts.app')

@section('title', __('reset.title'))

@section('content')
<div class="container py-5">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="auth-icon"><i class="bi bi-shield-lock"></i></span>
            <h1 class="h4 fw-bold text-navy mt-2 mb-1">{{ __('reset.new_title') }}</h1>
        </div>
        <form method="POST" action="{{ route('store.password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label fw-semibold" for="email">{{ __('staff.fields.email') }}</label>
                <input type="email" id="email" name="email" dir="ltr" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">{{ __('account.new_password') }}</label>
                <input type="password" id="password" name="password" dir="ltr" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required autofocus>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">{{ __('staff.password_hint') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password_confirmation">{{ __('staff.password_confirm') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" dir="ltr" class="form-control" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary btn-lg w-100">{{ __('reset.save') }}</button>
        </form>
    </div>
</div>
@endsection
