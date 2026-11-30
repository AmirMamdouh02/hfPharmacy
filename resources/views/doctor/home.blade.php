@extends('doctor.layouts.app')

@section('title', __('visits.home'))

@section('actions')
    <a href="{{ route('doctor.visits.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> {{ __('visits.new') }}</a>
@endsection

@section('content')
<div class="dr-home">
    <div class="dr-hello">
        <div>
            <h2>{{ __('visits.greeting', ['name' => __('visits.rx_doctor', ['name' => auth()->user()->name])]) }}</h2>
            <p>{{ __('visits.greeting_sub') }}</p>
        </div>
        <a href="{{ route('doctor.visits.create') }}" class="btn btn-light btn-lg"><i class="bi bi-file-earmark-plus"></i> {{ __('visits.new') }}</a>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([['today', 'bi-calendar-day', 'primary'], ['month', 'bi-calendar3', 'success'], ['patients', 'bi-people', 'warning'], ['total', 'bi-journal-medical', 'info']] as [$key, $icon, $tone])
            <div class="col-6 col-xl-3">
                <div class="card info-card mb-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="dr-stat-icon text-{{ $tone }} bg-{{ $tone }}-subtle"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="fs-3 fw-bold text-navy lh-1">{{ number_format($stats[$key]) }}</div>
                            <small class="text-muted">{{ __('visits.stat_'.$key) }}</small>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title">{{ __('visits.recent') }}</h5>
                        @if ($recent->isNotEmpty())<a href="{{ route('doctor.visits.index') }}" class="small">{{ __('visits.view_all') }}</a>@endif
                    </div>
                    @forelse ($recent as $v)
                        <a href="{{ route('doctor.visits.show', $v) }}" class="dr-visit-row">
                            <span class="avatar-circle">{{ mb_substr($v->patient_name, 0, 1) }}</span>
                            <span class="flex-grow-1 min-w-0">
                                <strong>{{ $v->patient_name }}</strong>
                                <small class="text-truncate d-block">{{ $v->diagnosis }}</small>
                            </span>
                            <span class="text-end small text-muted flex-shrink-0">
                                <bdi dir="ltr">{{ $v->visit_date->format('d/m/Y') }}</bdi><br>
                                {{ trans_choice('visits.medicines_count', $v->items_count, ['count' => $v->items_count]) }}
                            </span>
                        </a>
                    @empty
                        <div class="text-center py-5">
                            <i class="bi bi-journal-plus display-5 text-primary opacity-50"></i>
                            <p class="fw-semibold mt-2 mb-1">{{ __('visits.empty') }}</p>
                            <p class="text-muted small">{{ __('visits.empty_hint') }}</p>
                            <a href="{{ route('doctor.visits.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> {{ __('visits.new') }}</a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-calendar2-check text-primary me-1"></i> {{ __('visits.follow_ups') }}</h5>
                    @forelse ($followUps as $v)
                        <a href="{{ route('doctor.visits.show', $v) }}" class="dr-follow">
                            <span class="dr-date"><b>{{ $v->follow_up_date->format('d') }}</b>{{ $v->follow_up_date->translatedFormat('M') }}</span>
                            <span class="min-w-0">
                                <strong class="d-block text-truncate">{{ $v->patient_name }}</strong>
                                <small class="text-muted"><bdi dir="ltr">{{ $v->patient_phone }}</bdi></small>
                            </span>
                        </a>
                    @empty
                        <p class="text-muted small mb-0">{{ __('visits.no_follow_ups') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
