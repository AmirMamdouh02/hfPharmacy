{{-- مراحل الطلب: السلة ← البيانات والدفع ← تم. $active = 1 أو 2 أو 3 --}}
<ol class="co-progress" aria-label="{{ __('store.checkout') }}">
    @foreach ([['bi-bag', __('store.cart'), route('store.cart')], ['bi-clipboard-check', __('store.step_details'), null], ['bi-check2-circle', __('store.step_done'), null]] as $i => [$icon, $label, $url])
        @php $n = $i + 1; @endphp
        <li class="{{ $n < $active ? 'done' : ($n === $active ? 'current' : '') }}" @if ($n === $active) aria-current="step" @endif>
            @if ($url && $n < $active)
                <a href="{{ $url }}"><span class="cp-dot"><i class="bi bi-check-lg"></i></span><span class="cp-label">{{ $label }}</span></a>
            @else
                <span class="cp-dot"><i class="bi {{ $n < $active ? 'bi-check-lg' : $icon }}"></i></span><span class="cp-label">{{ $label }}</span>
            @endif
        </li>
    @endforeach
</ol>
