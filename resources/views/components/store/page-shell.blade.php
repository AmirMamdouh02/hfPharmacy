@props(['page', 'title', 'intro' => null])
{{-- هيدر + قائمة جانبية مشتركة لكل الصفحات الثابتة. المتغيرات: $page, $title, $intro --}}
@php
    $icons = ['about' => 'bi-info-circle', 'faq' => 'bi-question-circle', 'contact' => 'bi-headset', 'delivery-returns' => 'bi-truck', 'privacy' => 'bi-shield-lock', 'terms' => 'bi-file-text'];
@endphp
<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('store.page', 'faq') }}">{{ __('pages.help_center') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
            </ol>
        </nav>
        <h1><i class="bi {{ $icons[$page] }} me-2"></i>{{ $title }}</h1>
        @if ($intro)<p>{{ $intro }}</p>@endif
    </div>
</section>
<div class="container page-body">
    <div class="row g-4">
        <div class="col-lg-3 order-lg-first order-last">
            <div class="page-card p-3">
                <div class="small fw-bold text-muted px-2 mb-2">{{ __('pages.help_center') }}</div>
                <nav class="nav flex-column page-nav">
                    @foreach (\App\Http\Controllers\Store\PageController::PAGES as $p)
                        <a class="nav-link {{ $p === $page ? 'active' : '' }}" href="{{ route('store.page', $p) }}" @if ($p === $page) aria-current="page" @endif>
                            <i class="bi {{ $icons[$p] }}"></i>{{ __('pages.'.str_replace('-', '_', $p)) }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
        <div class="col-lg-9">
            {{ $slot }}
        </div>
    </div>
</div>
