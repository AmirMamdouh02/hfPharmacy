@extends('admin.layouts.app')

@section('title', __('import.preview_title'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('admin.products') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.products.import') }}">{{ __('import.nav') }}</a></li>
    <li class="breadcrumb-item active">{{ __('import.preview_title') }}</li>
@endsection

@php
    $s = $a['summary'];
    $saveCount = $s['create'] + $s['update'];
    $tones = ['create' => 'success', 'update' => 'primary', 'skip' => 'secondary', 'error' => 'danger'];
    $icons = ['create' => 'bi-plus-circle', 'update' => 'bi-arrow-repeat', 'skip' => 'bi-dash-circle', 'error' => 'bi-x-octagon'];
@endphp

@section('content')
<div class="import-page">
    <p class="text-muted small mb-3"><i class="bi bi-file-earmark-spreadsheet"></i> {{ __('import.file_name', ['name' => $a['file']]) }}</p>

    <div class="row g-3 mb-3">
        @foreach (['create', 'update', 'skip', 'error'] as $k)
            <div class="col-6 col-lg-3">
                <button type="button" class="card info-card imp-sum mb-0 w-100 text-start" data-filter="{{ $k }}" @disabled(! $s[$k])>
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="dr-stat-icon text-{{ $tones[$k] }} bg-{{ $tones[$k] }}-subtle"><i class="bi {{ $icons[$k] }}"></i></span>
                        <div>
                            <div class="fs-3 fw-bold text-navy lh-1">{{ number_format($s[$k]) }}</div>
                            <small class="text-muted">{{ __('import.sum_'.$k) }}</small>
                        </div>
                    </div>
                </button>
            </div>
        @endforeach
    </div>

    @if ($s['new_brands'])
        <div class="alert alert-info py-2 small"><i class="bi bi-tag"></i> {{ __('import.new_brands', ['list' => implode('، ', $s['new_brands'])]) }}</div>
    @endif
    @if ($a['unknown'])
        <div class="alert alert-warning py-2 small"><i class="bi bi-question-circle"></i> {{ __('import.unknown_cols', ['list' => implode('، ', $a['unknown'])]) }}</div>
    @endif

    <div class="card imp-confirm">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
            <div class="small text-muted">
                @if ($saveCount)
                    @if ($s['error'])<i class="bi bi-exclamation-triangle text-danger"></i> {{ __('import.confirm_hint') }}@endif
                @else
                    <i class="bi bi-x-circle text-danger"></i> {{ __('import.nothing') }}
                @endif
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.products.import') }}" class="btn btn-light">{{ __('import.cancel') }}</a>
                @if ($saveCount)
                    <form method="POST" action="{{ route('admin.products.import.store') }}" id="confirm-form">
                        @csrf
                        <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> {{ trans_choice('import.confirm', $saveCount, ['count' => $saveCount]) }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <div class="d-flex flex-wrap gap-2 mb-3 imp-filters">
                <button type="button" class="btn btn-sm btn-primary" data-filter="all">{{ __('import.filter_all') }} ({{ count($a['rows']) }})</button>
                @foreach (['create', 'update', 'skip', 'error'] as $k)
                    @if ($s[$k])<button type="button" class="btn btn-sm btn-light" data-filter="{{ $k }}">{{ __('import.act_'.$k) }} ({{ $s[$k] }})</button>@endif
                @endforeach
            </div>
            <div class="table-responsive">
                <table class="table align-middle products-table mb-0 imp-table">
                    <thead>
                        <tr>
                            <th style="width:70px">{{ __('import.line') }}</th>
                            <th style="width:110px">{{ __('import.action') }}</th>
                            <th>SKU</th>
                            <th>{{ __('products.fields.name_ar') }}</th>
                            <th>{{ __('import.details') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($a['rows'] as $r)
                            <tr data-action="{{ $r['action'] }}" class="{{ $r['action'] === 'error' ? 'table-danger-soft' : '' }}">
                                <td class="text-muted">{{ $r['line'] }}</td>
                                <td><span class="badge bg-{{ $tones[$r['action']] }}-subtle text-{{ $tones[$r['action']] }}-emphasis"><i class="bi {{ $icons[$r['action']] }}"></i> {{ __('import.act_'.$r['action']) }}</span></td>
                                <td class="small"><bdi dir="ltr">{{ $r['sku'] ?? '—' }}</bdi></td>
                                <td class="fw-semibold text-navy">{{ $r['name'] }}</td>
                                <td class="small">
                                    @if ($r['errors'])
                                        <ul class="imp-errors">@foreach ($r['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
                                    @else
                                        <span class="text-muted">
                                            @if ($r['action'] === 'update'){{ __('import.changes', ['count' => count($r['attrs'])]) }}@endif
                                            @if (isset($r['attrs']['price'])) · {{ number_format($r['attrs']['price'], 2) }} {{ __('admin.currency') }}@endif
                                            @if ($r['stock']) · {{ __('import.stock_short', ['count' => count($r['stock'])]) }}@endif
                                            @if ($r['brand_new']) · <span class="text-info">{{ __('import.brand_will_create', ['name' => $r['brand_new']]) }}</span>@endif
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rows = document.querySelectorAll('.imp-table tbody tr');
    const btns = document.querySelectorAll('.imp-filters [data-filter]');
    const apply = f => {
        rows.forEach(r => r.classList.toggle('d-none', f !== 'all' && r.dataset.action !== f));
        btns.forEach(b => { b.classList.toggle('btn-primary', b.dataset.filter === f); b.classList.toggle('btn-light', b.dataset.filter !== f); });
    };
    document.querySelectorAll('[data-filter]').forEach(b => b.addEventListener('click', () => apply(b.dataset.filter)));
    document.getElementById('confirm-form')?.addEventListener('submit', e => {
        const b = e.target.querySelector('button'); b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + b.textContent.trim();
    });
});
</script>
@endpush
