{{-- قالب الروشتة (لوحة الدكتور + الأدمن). بيتطبع لوحده من غير باقي الصفحة. --}}
@php
    $rxLocale = app()->getLocale();
    $rxLogo = \App\Support\ImageField::url(\App\Models\Setting::get('store_logo'));
    $rxStore = \App\Models\Setting::get('store_name_'.$rxLocale) ?: __('admin.brand');
    $rxBranch = $visit->branch;
@endphp
<article class="rx-paper" id="rx-paper">
    <header class="rx-head">
        <div class="rx-brand">
            @if ($rxLogo)
                <img src="{{ $rxLogo }}" alt="{{ $rxStore }}">
            @else
                <span class="rx-mark"><i class="bi bi-capsule-pill"></i></span>
            @endif
            <div>
                <strong>{{ $rxStore }}</strong>
                @if ($rxBranch)<small>{{ $rxBranch->name }}</small>@endif
            </div>
        </div>
        <div class="rx-doctor">
            <strong>{{ __('visits.rx_doctor', ['name' => $visit->doctor->name]) }}</strong>
            @if ($visit->doctor->specialty)<small>{{ $visit->doctor->specialty }}</small>@endif
        </div>
    </header>

    <dl class="rx-patient">
        <div class="wide"><dt>{{ __('visits.patient') }}</dt><dd>{{ $visit->patient_name }}</dd></div>
        <div><dt>{{ __('visits.date') }}</dt><dd><bdi dir="ltr">{{ $visit->visit_date->format('d/m/Y') }}</bdi></dd></div>
        @if ($visit->patient_age !== null)
            <div><dt>{{ __('visits.age') }}</dt><dd>{{ __('visits.age_years', ['age' => $visit->patient_age]) }}</dd></div>
        @endif
        @if ($visit->patient_gender)
            <div><dt>{{ __('visits.gender') }}</dt><dd>{{ __('visits.'.$visit->patient_gender) }}</dd></div>
        @endif
        <div><dt>{{ __('visits.patient_phone') }}</dt><dd><bdi dir="ltr">{{ $visit->patient_phone }}</bdi></dd></div>
        <div><dt>{{ __('visits.number') }}</dt><dd><bdi dir="ltr">{{ $visit->number }}</bdi></dd></div>
    </dl>

    <section class="rx-block">
        <h3>{{ __('visits.diagnosis') }}</h3>
        <p>{!! nl2br(e($visit->diagnosis)) !!}</p>
    </section>

    <section class="rx-meds">
        <div class="rx-symbol" aria-hidden="true">℞</div>
        <ol>
            @foreach ($visit->items as $item)
                <li>
                    <strong dir="auto">{{ $item->product_name }}</strong>
                    @php $line = array_filter([$item->dosage, $item->frequency, $item->duration]); @endphp
                    @if ($line)<span class="rx-line">{{ implode(' · ', $line) }}</span>@endif
                    @if ($item->instructions)<em>{{ $item->instructions }}</em>@endif
                </li>
            @endforeach
        </ol>
    </section>

    @if ($visit->notes)
        <section class="rx-block">
            <h3>{{ __('visits.notes') }}</h3>
            <p>{!! nl2br(e($visit->notes)) !!}</p>
        </section>
    @endif

    <footer class="rx-foot">
        <div>
            @if ($visit->follow_up_date)
                <span class="rx-next"><i class="bi bi-calendar2-check"></i> {{ __('visits.rx_next', ['date' => $visit->follow_up_date->format('d/m/Y')]) }}</span>
            @endif
            <small>{{ __('visits.rx_footer', ['store' => $rxStore]) }}</small>
            @if ($rxBranch)
                <small>{{ $rxBranch->address }}@if ($rxBranch->phone) · <bdi dir="ltr">{{ $rxBranch->phone }}</bdi>@endif</small>
            @endif
        </div>
        <div class="rx-sign"><span></span>{{ __('visits.rx_signature') }}</div>
    </footer>
</article>
