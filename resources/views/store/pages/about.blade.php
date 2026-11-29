@extends('store.layouts.app')

@php
    $section = __('pages.sections.about');
    $valueIcons = ['bi-bullseye', 'bi-patch-check', 'bi-person-badge', 'bi-geo-alt'];
    $services = [
        ['svc_delivery', 'bi-truck', route('store.shop')],
        ['svc_rx', 'bi-file-earmark-medical', route('store.prescriptions.upload')],
        ['svc_consult', 'bi-chat-heart', route('store.consultations')],
        ['svc_pickup', 'bi-shop', route('store.page', 'delivery-returns')],
        ['svc_blog', 'bi-journal-medical', route('store.blog')],
        ['svc_pay', 'bi-shield-lock', route('store.page', 'faq')],
    ];
    $numbers = array_filter([
        ['products', $stats['products'], 'bi-box-seam'],
        ['branches', $branches->count(), 'bi-shop'],
        $stats['delivered'] ? ['delivered', $stats['delivered'], 'bi-house-check'] : null,
        $stats['consultations'] ? ['consultations', $stats['consultations'], 'bi-chat-heart'] : null,
    ]);
@endphp

@section('title', __('pages.about'))
@section('description', $section['intro'])

@section('content')
{{-- ===== Hero ===== --}}
<section class="about-hero">
    <div class="hx-bg" aria-hidden="true"><span class="hx-blob b1"></span><span class="hx-blob b2"></span><span class="hx-dots"></span><span class="hx-capsule c1"></span><span class="hx-capsule c4"></span></div>
    <div class="container position-relative text-center">
        <nav aria-label="breadcrumb" class="d-flex justify-content-center">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('pages.about') }}</li>
            </ol>
        </nav>
        <span class="hx-badge hx-in" style="--i:0"><i class="bi bi-heart-pulse"></i> {{ __('pages.about') }}</span>
        <h1 class="hx-in" style="--i:1">{{ __('pages.about_hero_title') }}</h1>
        <p class="hx-in" style="--i:2">{{ __('pages.about_hero_text') }}</p>
    </div>
    <svg class="hx-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0,40 C240,95 480,95 720,55 C960,15 1200,10 1440,50 L1440,90 L0,90 Z" fill="#fff"/></svg>
</section>

{{-- ===== الأرقام ===== --}}
<div class="container about-numbers-wrap">
    <div class="about-numbers">
        @foreach ($numbers as [$key, $value, $icon])
            <div class="an-item">
                <i class="bi {{ $icon }}"></i>
                <strong><span data-count="{{ $value }}">{{ $value }}</span>{{ $key === 'products' ? '+' : '' }}</strong>
                <span>{{ __('pages.stat_'.$key) }}</span>
            </div>
        @endforeach
    </div>
</div>

{{-- ===== القصة + القيم ===== --}}
<section class="section">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="about-kicker">{{ __('pages.about') }}</span>
                <h2 class="about-h2">{{ __('pages.about_values') }}</h2>
                <p class="about-lead">{{ $section['intro'] }}</p>
                <a href="{{ route('store.page', 'contact') }}" class="btn btn-primary btn-lg mt-2"><i class="bi bi-headset"></i> {{ __('pages.contact') }}</a>
            </div>
            <div class="col-lg-7">
                <div class="value-grid">
                    @foreach ($section['blocks'] as $i => $b)
                        <div class="value-card">
                            <span class="vc-icon"><i class="bi {{ $valueIcons[$i] ?? 'bi-check2-circle' }}"></i></span>
                            <h3>{{ $b['title'] }}</h3>
                            <p>{{ $b['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== الخدمات ===== --}}
<section class="section section-soft">
    <div class="container">
        <div class="section-head justify-content-center text-center"><h2>{{ __('pages.about_services') }}</h2></div>
        <div class="svc-grid">
            @foreach ($services as [$key, $icon, $url])
                <a href="{{ $url }}" class="svc-card">
                    <span class="svc-icon"><i class="bi {{ $icon }}"></i></span>
                    <strong>{{ __('pages.'.$key) }}</strong>
                    <small>{{ __('pages.'.$key.'_text') }}</small>
                    <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} svc-go"></i>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== الفروع ===== --}}
@if ($branches->isNotEmpty())
    <section class="section">
        <div class="container">
            <div class="section-head"><h2><span class="hicon"><i class="bi bi-geo-alt"></i></span>{{ __('pages.about_branches') }}</h2></div>
            <div class="row g-3">
                @foreach ($branches as $b)
                    <div class="col-md-6 col-lg-4">@include('store.partials.branch-card', ['b' => $b])</div>
                @endforeach
            </div>
        </div>
    </section>
@endif

<div class="container pb-2">@include('store.consultations._cta')</div>
@endsection
