@php
    $hotline = \App\Models\Setting::get('hotline');
    $wa = \App\Models\Setting::get('whatsapp');
    $waLink = $wa ? 'https://wa.me/'.(str_starts_with($wa, '0') ? '2'.$wa : ltrim($wa, '+')) : null;
@endphp
<div class="cta-band mt-4">
    <div class="row align-items-center g-3">
        <div class="col-md-7">
            <h3 class="h4">{{ __('pages.still_need_help') }}</h3>
            <p class="mb-0 opacity-75">{{ __('pages.still_need_help_text') }}</p>
        </div>
        <div class="col-md-5 d-flex flex-wrap gap-2 justify-content-md-end">
            @if ($hotline)<a href="tel:{{ $hotline }}" class="btn btn-light"><i class="bi bi-telephone"></i> <bdi>{{ $hotline }}</bdi></a>@endif
            @if ($waLink)<a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><i class="bi bi-whatsapp"></i> {{ __('pages.whatsapp') }}</a>@endif
            @unless ($hotline || $waLink)<a href="{{ route('store.page', 'contact') }}" class="btn btn-light">{{ __('pages.contact') }}</a>@endunless
        </div>
    </div>
</div>
