{{-- كارت فرع: بيستخدم في الرئيسية وصفحة "تواصل معانا" --}}
<div class="branch-box">
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="bb-icon"><i class="bi bi-shop"></i></span>
        <div class="min-w-0">
            <h6 class="fw-bold text-navy mb-0">{{ $b->name }}</h6>
            <small class="text-muted">{{ $b->city }}</small>
        </div>
    </div>
    @if ($b->address)<div class="bb-row"><i class="bi bi-geo-alt"></i><span>{{ $b->address }}</span></div>@endif
    @if ($b->working_hours)<div class="bb-row"><i class="bi bi-clock"></i><bdi dir="ltr">{{ $b->working_hours }}</bdi></div>@endif
    @php $zones = $b->zones->where('is_active', true); @endphp
    @if ($zones->isNotEmpty())
        <div class="bb-row"><i class="bi bi-truck"></i><span>{{ __('pages.delivery_zones', ['count' => $zones->count(), 'list' => $zones->take(4)->pluck('name')->implode('، ')]) }}</span></div>
    @elseif ((float) $b->delivery_fee > 0)
        <div class="bb-row"><i class="bi bi-truck"></i><span>{{ __('pages.delivery_fee', ['amount' => number_format((float) $b->delivery_fee).' '.__('admin.currency')]) }}</span></div>
    @endif
    <div class="d-flex flex-wrap gap-2 mt-3">
        @if ($b->phone)<a href="tel:{{ $b->phone }}" class="btn btn-soft btn-sm"><i class="bi bi-telephone"></i> <bdi>{{ $b->phone }}</bdi></a>@endif
        @if ($b->latitude && $b->longitude)
            <a href="https://www.google.com/maps?q={{ $b->latitude }},{{ $b->longitude }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm"><i class="bi bi-map"></i> {{ __('store.directions') }}</a>
        @endif
    </div>
</div>
