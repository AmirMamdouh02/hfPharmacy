@extends('admin.layouts.app')

@section('title', __('visits.doctors'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('visits.doctors') }}</li>
@endsection

@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.visits.index') }}" class="btn btn-outline-primary"><i class="bi bi-journal-medical"></i> {{ __('visits.all_visits') }}</a>
        <a href="{{ route('admin.staff.create', ['role' => 'doctor']) }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('visits.add_doctor') }}</a>
    </div>
@endsection

@section('content')
<div class="row g-3 mb-3">
    @foreach ([['doctors', 'active_doctors', 'bi-heart-pulse', 'primary'], ['today', 'stat_today', 'bi-calendar-day', 'success'], ['month', 'stat_month', 'bi-calendar3', 'warning'], ['patients', 'stat_patients', 'bi-people', 'info']] as [$key, $label, $icon, $tone])
        <div class="col-6 col-xl-3">
            <div class="card info-card mb-0 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <span class="dr-stat-icon text-{{ $tone }} bg-{{ $tone }}-subtle"><i class="bi {{ $icon }}"></i></span>
                    <div>
                        <div class="fs-3 fw-bold text-navy lh-1">{{ number_format($totals[$key]) }}</div>
                        <small class="text-muted">{{ __('visits.'.$label) }}</small>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@if ($doctors->isEmpty() && ! request('q'))
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-heart-pulse display-5 text-primary opacity-50"></i>
            <p class="fw-semibold mt-2 mb-1">{{ __('visits.no_doctors') }}</p>
            <p class="text-muted small">{{ __('visits.no_doctors_hint') }}</p>
            <a href="{{ route('admin.staff.create', ['role' => 'doctor']) }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('visits.add_doctor') }}</a>
        </div>
    </div>
@else
    <form method="GET" class="mb-3" style="max-width: 420px">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('admin.search') }}">
        </div>
    </form>

    <div class="row g-3">
        @forelse ($doctors as $d)
            <div class="col-md-6 col-xxl-4">
                <a href="{{ route('admin.doctors.show', $d) }}" class="card dr-card h-100 mb-0 {{ $d->is_active ? '' : 'opacity-50' }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="avatar-circle avatar-lg"><i class="bi bi-heart-pulse"></i></span>
                            <div class="min-w-0">
                                <h5 class="mb-0 text-navy fw-bold text-truncate">{{ __('visits.rx_doctor', ['name' => $d->name]) }}</h5>
                                <div class="small text-muted">{{ $d->specialty ?: '—' }}</div>
                                <div class="small text-muted"><i class="bi bi-shop"></i> {{ $d->branch?->name ?? __('visits.branch_none') }}</div>
                            </div>
                            @unless ($d->is_active)<span class="badge bg-secondary ms-auto">{{ __('staff.disabled') }}</span>@endunless
                        </div>
                        <div class="dr-card-stats">
                            <div><strong>{{ $d->today_visits_count }}</strong><span>{{ __('visits.stat_today') }}</span></div>
                            <div><strong>{{ $d->month_visits_count }}</strong><span>{{ __('visits.stat_month') }}</span></div>
                            <div><strong>{{ $d->visits_count }}</strong><span>{{ __('visits.stat_total') }}</span></div>
                            <div><strong>{{ $patients[$d->id] ?? 0 }}</strong><span>{{ __('visits.stat_patients') }}</span></div>
                        </div>
                        <div class="small text-muted mt-3">
                            <i class="bi bi-clock-history"></i> {{ __('visits.last_visit') }}:
                            @if ($d->visits_max_visit_date)
                                <bdi dir="ltr">{{ \Illuminate\Support\Carbon::parse($d->visits_max_visit_date)->format('d/m/Y') }}</bdi>
                            @else
                                {{ __('visits.never') }}
                            @endif
                        </div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">{{ __('admin.no_data') }}</div></div></div>
        @endforelse
    </div>
@endif
@endsection
