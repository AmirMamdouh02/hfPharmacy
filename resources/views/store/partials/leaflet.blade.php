{{-- نشرة الدوا من openFDA (بتتحمّل في تاب "النشرة الطبية") --}}
@if (! $label && ! empty($quietEmpty))
    {{-- الاستخدامات من دليل الأدوية المصري ظاهرة بالفعل --}}
@elseif (! $label)
    <div class="lf-empty">
        <i class="bi bi-file-earmark-x"></i>
        <div>
            <strong>{{ __('drug.not_found') }}</strong>
            <p class="mb-2">{{ __('drug.not_found_text') }}</p>
            <a href="{{ route('store.consultations') }}" class="btn btn-sm btn-soft"><i class="bi bi-chat-heart"></i> {{ __('drug.ask_pharmacist') }}</a>
        </div>
    </div>
@else
    @php
        $icons = [
            'usage' => 'bi-bullseye', 'dosage' => 'bi-clock-history', 'interactions' => 'bi-shuffle', 'ask' => 'bi-person-raised-hand',
            'warnings' => 'bi-exclamation-triangle', 'contraindications' => 'bi-slash-circle', 'pregnancy' => 'bi-heart-pulse', 'storage' => 'bi-thermometer-half',
        ];
        $order = ['dosage', 'interactions', 'ask', 'warnings', 'contraindications', 'usage', 'pregnancy', 'storage'];
        $open = ['dosage'];
    @endphp
    <div class="leaflet">
        <div class="lf-head">
            <div>
                <span class="lf-source"><i class="bi bi-patch-check-fill"></i> {{ __('drug.source') }}</span>
                <h3 dir="ltr">{{ $label['generic'] }}</h3>
                <small>{{ __('drug.lang_note') }}@if ($label['updated']) · {{ __('drug.updated', ['date' => $label['updated']]) }}@endif</small>
            </div>
            @if ($label['rx'])<span class="badge bg-warning-subtle text-warning-emphasis">{{ __('drug.rx_label') }}</span>@endif
        </div>

        @if ($label['food'])
            <div class="lf-food">
                <h4><i class="bi bi-cup-hot"></i> {{ __('drug.food') }}</h4>
                <ul dir="ltr">
                    @foreach ($label['food'] as $line)<li>{{ $line }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="lf-sections">
            @foreach ($order as $key)
                @continue(empty($label['sections'][$key]))
                <details class="lf-sec lf-{{ $key }}" @if (in_array($key, $open, true)) open @endif>
                    <summary><i class="bi {{ $icons[$key] }}"></i> {{ __('drug.sec.'.$key) }}</summary>
                    <div dir="ltr" class="lf-body">
                        @foreach ($label['sections'][$key] as $p)<p>{{ $p }}</p>@endforeach
                    </div>
                </details>
            @endforeach
        </div>

        <div class="lf-foot">
            <i class="bi bi-info-circle"></i>
            <span>{{ __('drug.disclaimer') }}</span>
            <a href="{{ $label['url'] }}" target="_blank" rel="noopener nofollow">{{ __('drug.full_label') }} <i class="bi bi-box-arrow-up-right"></i></a>
        </div>
    </div>
@endif
