{{-- استخدامات الدوا بالعربي من دليل الأدوية المصري (محفوظة مع المنتج) --}}
@php $eg = $product->eg_data; @endphp
<div class="leaflet eg-uses">
    <div class="lf-head">
        <div>
            <span class="lf-source"><i class="bi bi-patch-check-fill"></i> {{ __('egdrugs.store_source') }}</span>
            <h3>{{ __('egdrugs.uses_title') }}</h3>
            @if (! empty($eg['arabic']))<small>{{ $eg['arabic'] }}@if (! empty($eg['company'])) · <bdi dir="ltr">{{ $eg['company'] }}</bdi>@endif</small>@endif
        </div>
    </div>
    <ul class="eg-uses-list">
        @foreach ($egUses as $use)
            <li><i class="bi bi-check2-circle"></i> <span>{{ $use }}</span></li>
        @endforeach
    </ul>
    <div class="lf-foot">
        <i class="bi bi-info-circle"></i>
        <span>{{ __('egdrugs.store_disclaimer') }}
            <a href="{{ \App\Services\DrugInfo\EgDrugs::SOURCE_URL }}" target="_blank" rel="noopener nofollow">{{ __('egdrugs.store_credit') }}</a></span>
    </div>
</div>
