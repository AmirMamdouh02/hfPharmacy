@extends('store.layouts.app')

@section('title', __('consultations.title'))
@section('description', __('consultations.subtitle'))

@php
    $err = fn ($f) => $errors->has($f) ? 'is-invalid' : '';
    $topics = \App\Models\Consultation::TOPICS;
@endphp

@section('content')
<section class="consult-hero">
    <div class="hx-bg" aria-hidden="true"><span class="hx-blob b1"></span><span class="hx-blob b2"></span><span class="hx-dots"></span></div>
    <div class="container position-relative">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('consultations.nav') }}</li>
            </ol>
        </nav>
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hx-badge"><span class="hx-live"></span> {{ __('consultations.free') }} · {{ __('consultations.reply_time') }}</span>
                <h1>{{ __('consultations.title') }}</h1>
                <p class="lead-text">{{ __('consultations.subtitle') }}</p>
                <div class="consult-points">
                    <span><i class="bi bi-shield-lock"></i> {{ __('consultations.private') }}</span>
                    <span><i class="bi bi-person-badge"></i> {{ __('store.trust_pharmacist') }}</span>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="consult-bubbles" aria-hidden="true">
                    <div class="cb q"><i class="bi bi-person-circle"></i><span>{{ __('consultations.topics.dosage') }}؟</span></div>
                    <div class="cb a"><i class="bi bi-person-badge-fill"></i><span>{{ __('consultations.pharmacist_reply') }} <span class="hx-typing"><i></i><i></i><i></i></span></span></div>
                    <div class="cb q2"><i class="bi bi-person-circle"></i><span>{{ __('consultations.topics.alternatives') }}؟</span></div>
                </div>
            </div>
        </div>
    </div>
    <svg class="hx-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,40 C240,95 480,95 720,55 C960,15 1200,10 1440,50 L1440,90 L0,90 Z" fill="#fff"/></svg>
</section>

<div class="container pb-4 consult-body">
    <div class="row g-4">
        {{-- ===== الفورم ===== --}}
        <div class="col-lg-8 order-lg-1">
            <div class="co-step consult-form" id="ask">
                <h2 class="h5 fw-bold text-navy mb-3"><i class="bi bi-chat-heart text-accent"></i> {{ __('consultations.form_title') }}</h2>

                @if (! $user)
                    <div class="consult-login">
                        <i class="bi bi-person-lock"></i>
                        <p class="mb-3">{{ __('consultations.login_needed') }}</p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="{{ route('store.login') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> {{ __('account.login_btn') }}</a>
                            <a href="{{ route('store.register') }}" class="btn btn-soft">{{ __('account.register_now') }}</a>
                        </div>
                    </div>
                @else
                    @if ($errors->any())
                        <div class="alert alert-danger small"><i class="bi bi-exclamation-octagon"></i> {{ __('admin.form_errors') }}</div>
                    @endif
                    <form method="POST" action="{{ route('store.consultations.store') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <label class="form-label fw-semibold">{{ __('consultations.topic') }}</label>
                        <div class="topic-grid mb-3">
                            @foreach ($topics as $key => $icon)
                                <label class="topic-option">
                                    <input type="radio" name="topic" value="{{ $key }}" @checked(old('topic', 'medication') === $key)>
                                    <span><i class="bi {{ $icon }}"></i>{{ __('consultations.topics.'.$key) }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-8">
                                <label class="form-label fw-semibold">{{ __('consultations.for_whom') }}</label>
                                <div class="btn-group w-100" role="group">
                                    @foreach (['self', 'child', 'other'] as $w)
                                        <input type="radio" class="btn-check" name="for_whom" id="fw-{{ $w }}" value="{{ $w }}" @checked(old('for_whom', 'self') === $w)>
                                        <label class="btn btn-outline-primary" for="fw-{{ $w }}">{{ __('consultations.for_'.$w) }}</label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold" for="age">{{ __('consultations.age') }} <span class="text-muted fw-normal small">({{ __('account.optional') }})</span></label>
                                <input type="number" id="age" name="age" min="0" max="120" dir="ltr" class="form-control {{ $err('age') }}" value="{{ old('age') }}">
                                @error('age')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="message">{{ __('consultations.message') }}</label>
                            <textarea id="message" name="message" rows="6" maxlength="3000" class="form-control {{ $err('message') }}" placeholder="{{ __('consultations.message_placeholder') }}" required>{{ old('message') }}</textarea>
                            @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="attachment">{{ __('consultations.attachment') }}</label>
                            <input type="file" id="attachment" name="attachment" accept="image/jpeg,image/png,image/webp" class="form-control {{ $err('attachment') }}">
                            <div class="form-text">{{ __('consultations.attachment_hint') }}</div>
                            @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label class="form-label fw-semibold">{{ __('consultations.contact_method') }}</label>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach (['site' => 'bi-person-circle', 'call' => 'bi-telephone', 'whatsapp' => 'bi-whatsapp'] as $m => $icon)
                                        <input type="radio" class="btn-check" name="contact_method" id="cm-{{ $m }}" value="{{ $m }}" @checked(old('contact_method', 'site') === $m)>
                                        <label class="btn btn-outline-primary btn-sm" for="cm-{{ $m }}"><i class="bi {{ $icon }}"></i> {{ __('consultations.contact_'.$m) }}</label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold" for="phone">{{ __('consultations.phone') }}</label>
                                <input type="tel" id="phone" name="phone" dir="ltr" class="form-control {{ $err('phone') }}" value="{{ old('phone', $user->phone) }}" required>
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <button class="btn btn-accent btn-lg w-100 btn-shine"><i class="bi bi-send"></i> {{ __('consultations.send') }}</button>
                        <div class="small text-muted text-center mt-2"><i class="bi bi-info-circle"></i> {{ __('consultations.disclaimer') }}</div>
                    </form>
                @endif
            </div>
        </div>

        {{-- ===== جنب الفورم ===== --}}
        <div class="col-lg-4 order-lg-2">
            <div class="emergency-box mb-3">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <strong>{{ __('consultations.emergency_title') }}</strong>
                    <p class="mb-0 small">{{ __('consultations.emergency_text') }}</p>
                    <a href="tel:123" class="btn btn-sm btn-light mt-2 fw-bold"><i class="bi bi-telephone-fill"></i> 123</a>
                </div>
            </div>
            <div class="co-step">
                @foreach ([1 => 'bi-pencil-square', 2 => 'bi-clipboard2-pulse', 3 => 'bi-bell'] as $n => $icon)
                    <div class="consult-step">
                        <span class="cs-num">{{ $n }}</span>
                        <div><strong>{{ __('consultations.how_'.$n) }}</strong><small>{{ __('consultations.how_'.$n.'_text') }}</small></div>
                    </div>
                @endforeach
            </div>
            @if ($user)
                <a href="{{ route('store.account.consultations') }}" class="btn btn-soft w-100"><i class="bi bi-chat-left-text"></i> {{ __('consultations.my_consultations') }}</a>
            @endif
        </div>
    </div>
</div>
@endsection
