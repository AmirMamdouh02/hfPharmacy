@extends('store.layouts.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $tools = [
        'bmi' => ['bi-calculator', 'bmi'],
        'water' => ['bi-droplet-half', 'water'],
        'due-date' => ['bi-calendar-heart', 'due'],
    ];
@endphp

@section('title', __('tools.title'))
@section('description', __('tools.meta'))

@push('jsonld')
    {{ \App\Support\Seo::jsonLd([
        '@type' => 'WebPage',
        'name' => __('tools.title'),
        'description' => __('tools.meta'),
        'url' => \App\Support\Seo::localized(route('store.tools')),
        'hasPart' => collect($tools)->map(fn ($t, $id) => [
            '@type' => 'WebApplication',
            'name' => __('tools.'.$t[1].'_title'),
            'applicationCategory' => 'HealthApplication',
            'operatingSystem' => 'Any',
            'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'EGP'],
            'url' => \App\Support\Seo::localized(route('store.tools')).'#'.$id,
        ])->values()->all(),
    ]) }}
@endpush

@section('content')
<section class="tools-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('tools.nav') }}</li>
            </ol>
        </nav>
        <h1>{{ __('tools.title') }}</h1>
        <p>{{ __('tools.subtitle') }}</p>
        <div class="tool-tabs" role="tablist" aria-label="{{ __('tools.title') }}">
            @foreach ($tools as $id => [$icon, $key])
                <button type="button" role="tab" id="tab-{{ $id }}" aria-controls="tool-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="{{ $loop->first ? 'on' : '' }}" data-tool-tab="{{ $id }}" @unless ($loop->first) tabindex="-1" @endunless>
                    <i class="bi {{ $icon }}"></i>
                    <span><strong>{{ __('tools.'.$key.'_title') }}</strong><small>{{ __('tools.'.$key.'_tag') }}</small></span>
                </button>
            @endforeach
        </div>
    </div>
</section>

<div class="container tools-body">
    {{-- ===== BMI ===== --}}
    <section class="tool-panel" id="tool-bmi" role="tabpanel" aria-labelledby="tab-bmi" data-tool="bmi">
        <div class="tool-grid">
            <form class="tool-form" novalidate data-calc="bmi">
                <h2><i class="bi bi-calculator"></i> {{ __('tools.bmi_title') }}</h2>
                <p class="text-muted small">{{ __('tools.bmi_intro') }}</p>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="bmi-w">{{ __('tools.weight') }}</label>
                        <div class="input-group"><input type="number" inputmode="decimal" id="bmi-w" name="w" min="20" max="300" step="0.1" class="form-control" required placeholder="70"><span class="input-group-text">{{ __('tools.kg') }}</span></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="bmi-h">{{ __('tools.height') }}</label>
                        <div class="input-group"><input type="number" inputmode="decimal" id="bmi-h" name="h" min="100" max="230" step="0.1" class="form-control" required placeholder="170"><span class="input-group-text">{{ __('tools.cm') }}</span></div>
                    </div>
                </div>
                <div class="tool-error d-none" role="alert"></div>
                <button class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-calculator"></i> {{ __('tools.calculate') }}</button>
                <p class="tool-note"><i class="bi bi-info-circle"></i> {{ __('tools.bmi_note') }}</p>
            </form>

            <div class="tool-result" aria-live="polite">
                <div class="tr-empty"><i class="bi bi-person-standing"></i><span>{{ __('tools.result_here') }}</span></div>
                <div class="tr-out d-none">
                    <small class="tr-label">{{ __('tools.your_bmi') }}</small>
                    <div class="tr-big"><span data-out="bmi">0</span></div>
                    <span class="tr-badge" data-out="bmi-cat"></span>
                    <div class="bmi-gauge" aria-hidden="true">
                        <span class="seg s1"></span><span class="seg s2"></span><span class="seg s3"></span><span class="seg s4"></span>
                        <span class="marker" data-out="bmi-marker"></span>
                    </div>
                    <div class="bmi-scale" aria-hidden="true"><span>15</span><span>18.5</span><span>25</span><span>30</span><span>40</span></div>
                    <p class="tr-text" data-out="bmi-range"></p>
                    <p class="tr-text" data-out="bmi-advice"></p>
                    <div class="tr-links">
                        <a href="{{ route('store.guide') }}" class="btn btn-soft btn-sm"><i class="bi bi-signpost-split"></i> {{ __('tools.bmi_link_guide') }}</a>
                        <a href="{{ route('store.consultations') }}" class="btn btn-soft btn-sm"><i class="bi bi-chat-heart"></i> {{ __('guide.ask') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Water ===== --}}
    <section class="tool-panel d-none" id="tool-water" role="tabpanel" aria-labelledby="tab-water" data-tool="water">
        <div class="tool-grid">
            <form class="tool-form" novalidate data-calc="water">
                <h2><i class="bi bi-droplet-half"></i> {{ __('tools.water_title') }}</h2>
                <p class="text-muted small">{{ __('tools.water_intro') }}</p>
                <div class="mb-3">
                    <label class="form-label" for="wt-w">{{ __('tools.weight') }}</label>
                    <div class="input-group"><input type="number" inputmode="decimal" id="wt-w" name="w" min="3" max="300" step="0.1" class="form-control" required placeholder="70"><span class="input-group-text">{{ __('tools.kg') }}</span></div>
                </div>
                <div class="mb-3">
                    <span class="form-label d-block">{{ __('tools.activity') }}</span>
                    <div class="seg-pick">
                        @foreach ([0 => 'act_0', 30 => 'act_30', 60 => 'act_60', 90 => 'act_90'] as $min => $label)
                            <label><input type="radio" name="act" value="{{ $min }}" @checked($min === 30)><span>{{ __('tools.'.$label) }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="wt-hot" name="hot" value="1"><label class="form-check-label" for="wt-hot">{{ __('tools.hot') }}</label></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="wt-preg" name="preg" value="1"><label class="form-check-label" for="wt-preg">{{ __('tools.pregnant') }}</label></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="wt-bf" name="bf" value="1"><label class="form-check-label" for="wt-bf">{{ __('tools.breastfeeding') }}</label></div>
                </div>
                <div class="tool-error d-none" role="alert"></div>
                <button class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-droplet"></i> {{ __('tools.calculate') }}</button>
                <p class="tool-note"><i class="bi bi-info-circle"></i> {{ __('tools.water_note') }}</p>
            </form>

            <div class="tool-result water" aria-live="polite">
                <div class="tr-empty"><i class="bi bi-cup-straw"></i><span>{{ __('tools.result_here') }}</span></div>
                <div class="tr-out d-none">
                    <small class="tr-label">{{ __('tools.your_water') }}</small>
                    <div class="tr-big"><span data-out="liters">0</span> <small>{{ __('tools.liters') }}</small></div>
                    <span class="tr-badge good" data-out="glasses"></span>
                    <div class="glasses" data-out="glass-row" aria-hidden="true"></div>
                    <ul class="tr-tips">
                        <li>{{ __('tools.water_tip1') }}</li>
                        <li>{{ __('tools.water_tip2') }}</li>
                        <li>{{ __('tools.water_tip3') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Due date ===== --}}
    <section class="tool-panel d-none" id="tool-due-date" role="tabpanel" aria-labelledby="tab-due-date" data-tool="due-date">
        <div class="tool-grid">
            <form class="tool-form" novalidate data-calc="due">
                <h2><i class="bi bi-calendar-heart"></i> {{ __('tools.due_title') }}</h2>
                <p class="text-muted small">{{ __('tools.due_intro') }}</p>
                <div class="mb-3">
                    <label class="form-label" for="due-lmp">{{ __('tools.lmp') }}</label>
                    <input type="date" id="due-lmp" name="lmp" class="form-control" required max="{{ now()->toDateString() }}">
                </div>
                <div class="mb-1">
                    <label class="form-label" for="due-cycle">{{ __('tools.cycle') }} <output class="fw-bold text-primary" for="due-cycle" data-out="cycle">28</output> {{ __('tools.days') }}</label>
                    <input type="range" class="form-range" id="due-cycle" name="cycle" min="21" max="40" value="28">
                </div>
                <div class="tool-error d-none" role="alert"></div>
                <button class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-calendar-check"></i> {{ __('tools.calculate') }}</button>
                <p class="tool-note"><i class="bi bi-info-circle"></i> {{ __('tools.due_note') }}</p>
            </form>

            <div class="tool-result due" aria-live="polite">
                <div class="tr-empty"><i class="bi bi-balloon-heart"></i><span>{{ __('tools.result_here') }}</span></div>
                <div class="tr-out d-none">
                    <small class="tr-label">{{ __('tools.your_due') }}</small>
                    <div class="tr-big date" data-out="edd"></div>
                    <span class="tr-badge good" data-out="week"></span>
                    <div class="preg-bar" aria-hidden="true"><span data-out="preg-fill"></span>
                        <i style="inset-inline-start: 32.5%"></i><i style="inset-inline-start: 67.5%"></i>
                    </div>
                    <div class="preg-scale" aria-hidden="true"><span>{{ __('tools.tri1') }}</span><span>{{ __('tools.tri2') }}</span><span>{{ __('tools.tri3') }}</span></div>
                    <p class="tr-text" data-out="left"></p>
                    <ul class="milestones" data-out="milestones"></ul>
                    <div class="tr-links">
                        <a href="{{ route('store.category', 'mother-baby') }}" class="btn btn-soft btn-sm"><i class="bi bi-bag-heart"></i> {{ __('tools.due_link_shop') }}</a>
                        <a href="{{ route('store.guide') }}" class="btn btn-soft btn-sm"><i class="bi bi-signpost-split"></i> {{ __('tools.due_link_guide') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="pd-disclaimer small text-muted mt-4"><i class="bi bi-info-circle"></i> {{ __('tools.disclaimer') }}</div>

    <div class="pb-4">@include('store.consultations._cta')</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const T = @json(__('tools.js'));
    const locale = @json($isAr ? 'ar-EG-u-nu-latn' : 'en-GB'); // أرقام إنجليزي زي باقي الموقع
    const nf = (n, d = 1) => new Intl.NumberFormat(locale, { maximumFractionDigits: d, minimumFractionDigits: d }).format(n);
    const fill = (s, map) => s.replace(/:(\w+)/g, (m, k) => (k in map ? map[k] : m));

    // ===== Tabs (+ #bmi / #water / #due-date في اللينك) =====
    const tabs = [...document.querySelectorAll('[data-tool-tab]')];
    const show = (id, focus = false) => {
        tabs.forEach((t) => {
            const on = t.dataset.toolTab === id;
            t.classList.toggle('on', on);
            t.setAttribute('aria-selected', on);
            t.tabIndex = on ? 0 : -1;
            if (on && focus) t.focus();
        });
        document.querySelectorAll('[data-tool]').forEach((p) => p.classList.toggle('d-none', p.dataset.tool !== id));
    };
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => { show(t.dataset.toolTab); history.replaceState(null, '', '#' + t.dataset.toolTab); });
        t.addEventListener('keydown', (e) => {
            const dir = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (!dir) return;
            const rtl = document.documentElement.dir === 'rtl' ? -1 : 1;
            const next = tabs[(i + dir * rtl + tabs.length) % tabs.length];
            show(next.dataset.toolTab, true);
        });
    });
    const fromHash = location.hash.slice(1);
    if (tabs.some((t) => t.dataset.toolTab === fromHash)) show(fromHash);

    const out = (form, key) => form.closest('.tool-grid').querySelector(`[data-out="${key}"]`);
    const reveal = (form) => {
        const box = form.closest('.tool-grid').querySelector('.tool-result');
        box.querySelector('.tr-empty').classList.add('d-none');
        const o = box.querySelector('.tr-out');
        o.classList.remove('d-none');
        o.classList.remove('pop'); void o.offsetWidth; o.classList.add('pop');
        if (window.innerWidth < 992) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
    const error = (form, msg) => {
        const e = form.querySelector('.tool-error');
        e.textContent = msg || '';
        e.classList.toggle('d-none', !msg);
        return !msg;
    };

    // ===== BMI =====
    const bmiForm = document.querySelector('[data-calc="bmi"]');
    bmiForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const w = parseFloat(bmiForm.w.value), h = parseFloat(bmiForm.h.value);
        if (!error(bmiForm, !(w >= 20 && w <= 300) || !(h >= 100 && h <= 230) ? T.bmi_invalid : '')) return;
        const m = h / 100, bmi = w / (m * m);
        const cats = [[18.5, 'under', 'warn'], [25, 'normal', 'good'], [30, 'over', 'warn'], [Infinity, 'obese', 'bad']];
        const [, key, cls] = cats.find(([max]) => bmi < max);
        out(bmiForm, 'bmi').textContent = nf(bmi);
        const badge = out(bmiForm, 'bmi-cat');
        badge.textContent = T['bmi_' + key];
        badge.className = 'tr-badge ' + cls;
        const pos = Math.min(100, Math.max(0, (bmi - 15) / 25 * 100));
        out(bmiForm, 'bmi-marker').style.insetInlineStart = pos + '%';
        out(bmiForm, 'bmi-range').textContent = fill(T.bmi_range, { min: nf(18.5 * m * m), max: nf(24.9 * m * m) });
        out(bmiForm, 'bmi-advice').textContent = T['bmi_advice_' + key];
        reveal(bmiForm);
    });

    // ===== Water =====
    const wForm = document.querySelector('[data-calc="water"]');
    wForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const w = parseFloat(wForm.w.value);
        if (!error(wForm, !(w >= 3 && w <= 300) ? T.water_invalid : '')) return;
        const act = parseInt(wForm.act.value || '0', 10);
        let ml = w * 33 + act / 30 * 350;
        if (wForm.hot.checked) ml += 500;
        if (wForm.preg.checked) ml += 300;
        if (wForm.bf.checked) ml += 700;
        const liters = Math.round(ml / 100) / 10;
        const glasses = Math.ceil(ml / 250);
        out(wForm, 'liters').textContent = nf(liters);
        out(wForm, 'glasses').textContent = fill(T.glasses, { n: new Intl.NumberFormat(locale).format(glasses) });
        out(wForm, 'glass-row').innerHTML = Array.from({ length: Math.min(glasses, 20) }, (_, i) => `<i class="bi bi-cup-fill" style="--i:${i}"></i>`).join('');
        reveal(wForm);
    });

    // ===== Due date =====
    const dForm = document.querySelector('[data-calc="due"]');
    const cycleOut = out(dForm, 'cycle');
    dForm.cycle.addEventListener('input', () => { cycleOut.textContent = dForm.cycle.value; });
    const DAY = 864e5;
    const fmt = (d) => new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(d);
    const fmtShort = (d) => new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short' }).format(d);
    dForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const v = dForm.lmp.value;
        const today = new Date(); today.setHours(0, 0, 0, 0);
        const lmp = v ? new Date(v + 'T00:00:00') : null;
        const ago = lmp ? Math.round((today - lmp) / DAY) : -1;
        const msg = !lmp || isNaN(lmp) ? T.due_invalid : ago < 0 ? T.due_future : ago > 44 * 7 ? T.due_old : '';
        if (!error(dForm, msg)) return;
        const shift = parseInt(dForm.cycle.value, 10) - 28;
        const edd = new Date(lmp.getTime() + (280 + shift) * DAY);
        const ga = Math.max(0, ago - shift);              // عمر الحمل بالأيام
        const weeks = Math.floor(ga / 7), days = ga % 7;
        const left = Math.round((edd - today) / DAY);
        out(dForm, 'edd').textContent = fmt(edd);
        out(dForm, 'week').textContent = ga < 14 ? T.due_too_early : fill(T.due_week, { w: weeks, d: days, t: T['tri' + (weeks < 13 ? 1 : weeks < 27 ? 2 : 3)] });
        out(dForm, 'preg-fill').style.width = Math.min(100, ga / 280 * 100) + '%';
        out(dForm, 'left').textContent = left > 0 ? fill(T.due_left, { n: left, w: Math.floor(left / 7) }) : T.due_passed;
        const at = (wk) => new Date(lmp.getTime() + (wk * 7 + shift) * DAY);
        out(dForm, 'milestones').innerHTML = T.milestones.map(([wk, text]) =>
            `<li class="${weeks >= wk ? 'done' : ''}"><b>${fmtShort(at(wk))}</b><span>${text}</span></li>`).join('');
        reveal(dForm);
    });
})();
</script>
@endpush
