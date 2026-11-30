@extends('doctor.layouts.app')

@section('title', $visit->exists ? __('visits.edit').' '.$visit->number : __('visits.new'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctor.visits.index') }}">{{ __('visits.my_visits') }}</a></li>
    <li class="breadcrumb-item active">{{ $visit->exists ? $visit->number : __('visits.new') }}</li>
@endsection

@php
    $f = fn (string $field) => old($field, $visit->{$field} instanceof \Carbon\CarbonInterface ? $visit->{$field}->format('Y-m-d') : $visit->{$field});
    $err = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    $initialRows = collect(old('items', $rows))->map(fn ($r) => [
        'product_id' => (int) ($r['product_id'] ?? 0),
        'name' => (string) ($r['name'] ?? ''),
        'dosage' => (string) ($r['dosage'] ?? ''),
        'frequency' => (string) ($r['frequency'] ?? ''),
        'duration' => (string) ($r['duration'] ?? ''),
        'instructions' => (string) ($r['instructions'] ?? ''),
    ])->filter(fn ($r) => $r['product_id'] > 0)->values();
@endphp

@section('content')
<form method="POST" action="{{ $visit->exists ? route('doctor.visits.update', $visit) : route('doctor.visits.store') }}" id="visit-form" novalidate>
    @csrf
    @if ($visit->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-8">
            {{-- المريض --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person-vcard text-primary me-1"></i> {{ __('visits.section_patient') }}</h5>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="patient_phone">{{ __('visits.patient_phone') }} <span class="text-danger">*</span></label>
                            <input type="tel" id="patient_phone" name="patient_phone" dir="ltr" inputmode="tel" class="form-control {{ $err('patient_phone') }}" value="{{ $f('patient_phone') }}" placeholder="01xxxxxxxxx" autocomplete="off" required>
                            @error('patient_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="patient_name">{{ __('visits.patient_name') }} <span class="text-danger">*</span></label>
                            <input type="text" id="patient_name" name="patient_name" class="form-control {{ $err('patient_name') }}" value="{{ $f('patient_name') }}" autocomplete="off" required>
                            @error('patient_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 d-none" id="returning">
                            <div class="dr-returning">
                                <i class="bi bi-clock-history"></i>
                                <div class="flex-grow-1">
                                    <strong id="returning-text"></strong>
                                    <div id="returning-list" class="small"></div>
                                </div>
                                <button type="button" class="btn btn-sm btn-primary" id="returning-fill">{{ __('visits.fill_from_last') }}</button>
                            </div>
                        </div>

                        <div class="col-md-3 col-6">
                            <label class="form-label" for="patient_age">{{ __('visits.age') }}</label>
                            <input type="number" id="patient_age" name="patient_age" min="0" max="120" class="form-control {{ $err('patient_age') }}" value="{{ $f('patient_age') }}">
                            @error('patient_age')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 col-6">
                            <label class="form-label d-block">{{ __('visits.gender') }}</label>
                            <div class="btn-group w-100" role="group">
                                @foreach (['male' => 'bi-gender-male', 'female' => 'bi-gender-female'] as $g => $icon)
                                    <input type="radio" class="btn-check" name="patient_gender" id="g-{{ $g }}" value="{{ $g }}" @checked($f('patient_gender') === $g)>
                                    <label class="btn btn-outline-primary" for="g-{{ $g }}"><i class="bi {{ $icon }}"></i> {{ __('visits.'.$g) }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="visit_date">{{ __('visits.date') }} <span class="text-danger">*</span></label>
                            <input type="date" id="visit_date" name="visit_date" dir="ltr" max="{{ today()->format('Y-m-d') }}" class="form-control {{ $err('visit_date') }}" value="{{ $f('visit_date') }}" required>
                            @error('visit_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- الكشف --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-clipboard2-pulse text-primary me-1"></i> {{ __('visits.section_exam') }}</h5>
                    <div class="mb-3">
                        <label class="form-label" for="diagnosis">{{ __('visits.diagnosis') }} <span class="text-danger">*</span></label>
                        <textarea id="diagnosis" name="diagnosis" rows="3" maxlength="2000" class="form-control {{ $err('diagnosis') }}" placeholder="{{ __('visits.diagnosis_placeholder') }}" required>{{ $f('diagnosis') }}</textarea>
                        @error('diagnosis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="notes">{{ __('visits.notes') }}</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="3000" class="form-control {{ $err('notes') }}" placeholder="{{ __('visits.notes_placeholder') }}">{{ $f('notes') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- العلاج --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-capsule text-primary me-1"></i> {{ __('visits.section_treatment') }} <span class="badge bg-primary-subtle text-primary-emphasis ms-1" id="med-count">0</span></h5>

                    <div class="med-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="med-q" class="form-control form-control-lg {{ $errors->has('items') ? 'is-invalid' : '' }}" placeholder="{{ __('visits.search_medicine') }}" autocomplete="off" aria-autocomplete="list" aria-controls="med-results">
                        <div class="med-results d-none" id="med-results" role="listbox"></div>
                    </div>
                    <div class="form-text mb-2">{{ __('visits.medicine_hint') }}</div>
                    @error('items')<div class="text-danger small mb-2"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>@enderror
                    @if ($errors->has('items.*'))<div class="text-danger small mb-2"><i class="bi bi-exclamation-circle"></i> {{ collect($errors->get('items.*'))->flatten()->first() }}</div>@endif

                    <div id="med-rows" class="med-rows"></div>
                    <p class="text-muted small text-center py-3 mb-0 border rounded-3 border-dashed" id="med-empty">{{ __('visits.no_medicines_yet') }}</p>

                    <datalist id="dl-frequency">@foreach (__('visits.quick_frequency') as $o)<option value="{{ $o }}">@endforeach</datalist>
                    <datalist id="dl-instructions">@foreach (__('visits.quick_instructions') as $o)<option value="{{ $o }}">@endforeach</datalist>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="dr-side">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-calendar2-check text-primary me-1"></i> {{ __('visits.follow_up') }}</h5>
                        <input type="date" id="follow_up_date" name="follow_up_date" dir="ltr" class="form-control {{ $err('follow_up_date') }}" value="{{ $f('follow_up_date') }}">
                        @error('follow_up_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-flex flex-wrap gap-1 mt-2" id="fu-quick">
                            @foreach ([3, 7, 14, 30] as $d)
                                <button type="button" class="btn btn-sm btn-light" data-days="{{ $d }}">+{{ $d }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-body d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check2-circle"></i> {{ __('visits.save') }}</button>
                        <button type="submit" name="print" value="1" class="btn btn-outline-primary"><i class="bi bi-printer"></i> {{ __('visits.save_print') }}</button>
                        <a href="{{ $visit->exists ? route('doctor.visits.show', $visit) : route('doctor.visits.index') }}" class="btn btn-light">{{ __('products.cancel') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const t = {{ Js::from([
        'dosage' => __('visits.dosage'), 'dosage_ph' => __('visits.dosage_placeholder'),
        'frequency' => __('visits.frequency'), 'frequency_ph' => __('visits.frequency_placeholder'),
        'duration' => __('visits.duration'), 'duration_ph' => __('visits.duration_placeholder'),
        'instructions' => __('visits.instructions'), 'instructions_ph' => __('visits.instructions_placeholder'),
        'remove' => __('visits.remove'), 'in_stock' => __('visits.in_stock'), 'out_of_stock' => __('visits.out_of_stock'),
        'rx' => __('visits.rx_only'), 'no_match' => __('visits.no_match'), 'returning' => __('visits.returning', ['count' => ':count']),
    ]) }};
    const searchUrl = {{ Js::from(route('doctor.products.search')) }};
    const patientUrl = {{ Js::from(route('doctor.patient')) }};
    const rowsEl = document.getElementById('med-rows');
    const emptyEl = document.getElementById('med-empty');
    const countEl = document.getElementById('med-count');
    const q = document.getElementById('med-q');
    const results = document.getElementById('med-results');
    let seq = 0;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const refresh = () => {
        const n = rowsEl.children.length;
        countEl.textContent = n;
        emptyEl.classList.toggle('d-none', n > 0);
        [...rowsEl.children].forEach((row, i) => row.querySelector('.med-num').textContent = i + 1);
    };

    const addRow = (r, focus = false) => {
        if ([...rowsEl.querySelectorAll('[data-pid]')].some(el => +el.dataset.pid === +r.product_id)) {
            const dup = rowsEl.querySelector(`[data-pid="${r.product_id}"]`);
            dup.classList.add('flash'); setTimeout(() => dup.classList.remove('flash'), 900);
            return;
        }
        const i = seq++;
        const stock = r.stock === undefined || !r.has_branch ? '' :
            `<span class="badge ${r.stock > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis'}">${r.stock > 0 ? t.in_stock : t.out_of_stock}</span>`;
        const field = (key, list = '') => `
            <div class="med-field">
                <label class="form-label small mb-1" for="it-${i}-${key}">${t[key]}</label>
                <input type="text" id="it-${i}-${key}" name="items[${i}][${key}]" class="form-control form-control-sm" maxlength="${key === 'instructions' ? 255 : 120}"
                       placeholder="${esc(t[key + '_ph'])}" value="${esc(r[key])}" ${list ? `list="${list}"` : ''}>
            </div>`;
        const row = document.createElement('div');
        row.className = 'med-row';
        row.dataset.pid = r.product_id;
        row.innerHTML = `
            <div class="med-row-head">
                <span class="med-num"></span>
                <strong class="flex-grow-1" dir="auto">${esc(r.name)}</strong>
                ${stock}
                <button type="button" class="btn btn-sm btn-link text-danger med-remove" title="${esc(t.remove)}" aria-label="${esc(t.remove)}"><i class="bi bi-x-lg"></i></button>
                <input type="hidden" name="items[${i}][product_id]" value="${+r.product_id}">
                <input type="hidden" name="items[${i}][name]" value="${esc(r.name)}">
            </div>
            <div class="med-fields">${field('dosage')}${field('frequency', 'dl-frequency')}${field('duration')}${field('instructions', 'dl-instructions')}</div>`;
        row.querySelector('.med-remove').addEventListener('click', () => { row.remove(); refresh(); });
        rowsEl.appendChild(row);
        refresh();
        if (focus) row.querySelector('input[type=text]').focus();
    };

    {{ Js::from($initialRows) }}.forEach(r => addRow(r));
    refresh();

    // ===== بحث الأدوية =====
    let timer, ctrl, items = [], active = -1;
    const close = () => { results.classList.add('d-none'); active = -1; };
    const paint = () => {
        if (!items.length) { results.innerHTML = `<div class="med-none">${esc(t.no_match)}</div>`; results.classList.remove('d-none'); return; }
        results.innerHTML = items.map((p, i) => `
            <button type="button" class="med-opt ${i === active ? 'active' : ''}" data-i="${i}" role="option">
                <span class="min-w-0"><strong dir="auto">${esc(p.name)}${p.strength ? ' ' + esc(p.strength) : ''}</strong>
                ${p.ingredient ? `<small dir="auto">${esc(p.ingredient)}</small>` : ''}</span>
                <span class="text-nowrap">${p.rx ? `<span class="badge bg-warning-subtle text-warning-emphasis">${esc(t.rx)}</span> ` : ''}${p.has_branch ? `<i class="bi bi-circle-fill ${p.stock > 0 ? 'text-success' : 'text-danger'}" style="font-size:8px"></i>` : ''}</span>
            </button>`).join('');
        results.classList.remove('d-none');
    };
    const pick = i => {
        const p = items[i]; if (!p) return;
        addRow({ product_id: p.id, name: p.name + (p.strength ? ' ' + p.strength : ''), stock: p.stock, has_branch: p.has_branch }, true);
        q.value = ''; close();
    };
    q.addEventListener('input', () => {
        clearTimeout(timer);
        const term = q.value.trim();
        if (term.length < 2) { close(); return; }
        timer = setTimeout(async () => {
            ctrl?.abort(); ctrl = new AbortController();
            try {
                const res = await fetch(`${searchUrl}?q=${encodeURIComponent(term)}`, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
                items = await res.json(); active = items.length ? 0 : -1; paint();
            } catch (e) { /* aborted */ }
        }, 220);
    });
    q.addEventListener('keydown', e => {
        if (results.classList.contains('d-none')) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, items.length - 1); paint(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); paint(); }
        else if (e.key === 'Enter') { e.preventDefault(); pick(active); }
        else if (e.key === 'Escape') { close(); }
    });
    results.addEventListener('mousedown', e => { const b = e.target.closest('.med-opt'); if (b) { e.preventDefault(); pick(+b.dataset.i); } });
    q.addEventListener('blur', () => setTimeout(close, 150));
    // Enter في البحث ما يبعتش الفورم
    document.getElementById('visit-form').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target === q) e.preventDefault(); });

    // ===== مريض راجع =====
    const phone = document.getElementById('patient_phone');
    const box = document.getElementById('returning');
    let last = null, lastPhone = '';
    const lookup = async () => {
        const v = phone.value.trim();
        if (v === lastPhone) return; lastPhone = v;
        if (v.replace(/\D/g, '').length < 8) { box.classList.add('d-none'); return; }
        try {
            const res = await fetch(`${patientUrl}?phone=${encodeURIComponent(v)}`, { headers: { Accept: 'application/json' } });
            last = await res.json();
        } catch (e) { last = null; }
        if (!last) { box.classList.add('d-none'); return; }
        document.getElementById('returning-text').textContent = t.returning.replace(':count', last.count);
        document.getElementById('returning-list').innerHTML = last.visits.map(v => `<a href="${esc(v.url)}" target="_blank"><bdi dir="ltr">${esc(v.date)}</bdi> — ${esc(v.diagnosis)}</a>`).join('<br>');
        box.classList.remove('d-none');
    };
    phone.addEventListener('change', lookup);
    phone.addEventListener('blur', lookup);
    document.getElementById('returning-fill').addEventListener('click', () => {
        if (!last) return;
        document.getElementById('patient_name').value = last.name || '';
        if (last.age !== null) document.getElementById('patient_age').value = last.age;
        if (last.gender) document.getElementById('g-' + last.gender).checked = true;
        document.getElementById('diagnosis').focus();
    });
    if (phone.value && !{{ Js::from($visit->exists) }}) lookup();

    // ===== ميعاد المتابعة السريع =====
    document.querySelectorAll('#fu-quick [data-days]').forEach(b => b.addEventListener('click', () => {
        const base = document.getElementById('visit_date').value ? new Date(document.getElementById('visit_date').value) : new Date();
        base.setDate(base.getDate() + +b.dataset.days);
        document.getElementById('follow_up_date').value = base.toISOString().slice(0, 10);
    }));
});
</script>
@endpush
