{{-- نتيجة فحص التفاعلات بين أدوية السلة (فاضي لو مفيش تنبيهات) --}}
@if ($warnings)
    <div class="ix-card" role="alert">
        <div class="ix-head">
            <span class="ix-icon"><i class="bi bi-exclamation-diamond"></i></span>
            <div>
                <strong>{{ trans_choice('drug.ix_title', count($warnings), ['count' => count($warnings)]) }}</strong>
                <small>{{ __('drug.ix_sub') }}</small>
            </div>
        </div>
        <ul class="ix-list">
            @foreach ($warnings as $w)
                <li>
                    <div class="ix-pair">
                        <b>{{ $w['a'] }}</b> <i class="bi bi-arrow-left-right"></i> <b>{{ $w['b'] }}</b>
                        <span class="badge {{ $w['type'] === 'duplicate' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                            {{ __('drug.ix_'.$w['type']) }}
                        </span>
                    </div>
                    @if ($w['type'] === 'duplicate')
                        <p>{{ __('drug.ix_duplicate_text', ['ingredient' => \Illuminate\Support\Str::title($w['term'])]) }}</p>
                    @elseif ($w['snippet'])
                        <p dir="ltr" class="ix-quote">“{{ $w['snippet'] }}”</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="ix-foot">
            <span><i class="bi bi-info-circle"></i> {{ __('drug.ix_note') }}</span>
            <a href="{{ route('store.consultations') }}" class="btn btn-sm btn-primary"><i class="bi bi-chat-heart"></i> {{ __('drug.ask_pharmacist') }}</a>
        </div>
    </div>
@endif
