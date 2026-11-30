@extends('admin.layouts.app')

@section('title', __('visits.rx_doctor', ['name' => $doctor->name]))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.doctors.index') }}">{{ __('visits.doctors') }}</a></li>
    <li class="breadcrumb-item active">{{ $doctor->name }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.staff.edit', $doctor) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> {{ __('visits.edit_account') }}</a>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body text-center pt-4">
                <span class="avatar-circle avatar-lg mx-auto mb-2"><i class="bi bi-heart-pulse"></i></span>
                <h4 class="text-navy fw-bold mb-0">{{ __('visits.rx_doctor', ['name' => $doctor->name]) }}</h4>
                <div class="text-muted">{{ $doctor->specialty ?: '—' }}</div>
                <span class="badge {{ $doctor->is_active ? 'bg-success' : 'bg-secondary' }} mt-2">{{ __($doctor->is_active ? 'customers.active' : 'staff.disabled') }}</span>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('admin.branch') }}</span><span>{{ $doctor->branch?->name ?? __('visits.branch_none') }}</span></li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('staff.fields.email') }}</span><bdi>{{ $doctor->email ?: '—' }}</bdi></li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('staff.fields.phone') }}</span><bdi dir="ltr">{{ $doctor->phone ?: '—' }}</bdi></li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('visits.since') }}</span><bdi dir="ltr">{{ $stats['first'] ? \Illuminate\Support\Carbon::parse($stats['first'])->format('d/m/Y') : '—' }}</bdi></li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('visits.last_visit') }}</span><bdi dir="ltr">{{ $stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->format('d/m/Y') : '—' }}</bdi></li>
            </ul>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">{{ __('visits.top_medicines') }}</h5>
                @php $maxTimes = max(1, (int) ($topMedicines->max('times') ?? 1)); @endphp
                @forelse ($topMedicines as $m)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small"><span class="fw-semibold text-truncate" dir="auto">{{ $m->name }}</span><span class="text-muted text-nowrap ms-2">{{ __('visits.times', ['count' => $m->times]) }}</span></div>
                        <div class="progress" style="height:6px"><div class="progress-bar" style="width: {{ round($m->times / $maxTimes * 100) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">—</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="row g-3 mb-3">
            @foreach ([['today', 'bi-calendar-day', 'primary'], ['month', 'bi-calendar3', 'success'], ['total', 'bi-journal-medical', 'info'], ['patients', 'bi-people', 'warning']] as [$key, $icon, $tone])
                <div class="col-6 col-md-3">
                    <div class="card info-card mb-0 h-100">
                        <div class="card-body py-3">
                            <span class="dr-stat-icon text-{{ $tone }} bg-{{ $tone }}-subtle mb-2"><i class="bi {{ $icon }}"></i></span>
                            <div class="fs-3 fw-bold text-navy lh-1">{{ number_format($stats[$key]) }}</div>
                            <small class="text-muted">{{ __('visits.stat_'.$key) }}</small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">{{ __('visits.last_6_months') }}</h5>
                @php $maxMonth = max(1, $monthly->max('count')); @endphp
                <div class="dr-bars">
                    @foreach ($monthly as $m)
                        <div class="dr-bar">
                            <span class="dr-bar-val">{{ $m['count'] }}</span>
                            <span class="dr-bar-fill" style="height: {{ max(4, round($m['count'] / $maxMonth * 100)) }}%"></span>
                            <span class="dr-bar-lbl">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        @include('doctor.partials.visit-filters', ['action' => route('admin.doctors.show', $doctor), 'doctors' => null])
        @include('doctor.partials.visits-table', ['showRoute' => 'admin.visits.show', 'showDoctor' => false])
    </div>
</div>
@endsection
