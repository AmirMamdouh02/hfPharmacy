@extends('store.layouts.app')

@section('title', __('reset.title'))

@section('content')
<div class="container py-5">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="auth-icon"><i class="bi bi-key"></i></span>
            <h1 class="h4 fw-bold text-navy mt-2 mb-1">{{ __('reset.title') }}</h1>
            <p class="text-muted small">{{ __('reset.subtitle') }}</p>
        </div>
        <form method="POST" action="{{ route('store.password.send') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="login">{{ __('account.login_field') }}</label>
                <input type="text" id="login" name="login" dir="ltr" value="{{ old('login') }}" class="form-control form-control-lg @error('login') is-invalid @enderror" placeholder="01xxxxxxxxx" required autofocus>
                @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary btn-lg w-100">{{ __('reset.send') }}</button>
        </form>
        <div class="text-center mt-4 small"><a href="{{ route('store.login') }}"><i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i> {{ __('reset.back_to_login') }}</a></div>
    </div>
</div>
@endsection
