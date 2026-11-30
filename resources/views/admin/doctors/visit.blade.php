@extends('admin.layouts.app')

@section('title', $visit->number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.doctors.index') }}">{{ __('visits.doctors') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.doctors.show', $visit->doctor) }}">{{ $visit->doctor->name }}</a></li>
    <li class="breadcrumb-item active">{{ $visit->number }}</li>
@endsection

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> {{ __('visits.print') }}</button>
@endsection

@section('content')
<div class="row g-3 rx-page">
    <div class="col-xl-8">
        @include('doctor.partials.prescription')
    </div>
    <div class="col-xl-4 no-print">
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">{{ __('visits.doctor') }}</h5>
                <a href="{{ route('admin.doctors.show', $visit->doctor) }}" class="d-flex align-items-center gap-2">
                    <span class="avatar-circle"><i class="bi bi-heart-pulse"></i></span>
                    <span><strong class="d-block">{{ __('visits.rx_doctor', ['name' => $visit->doctor->name]) }}</strong><small class="text-muted">{{ $visit->doctor->specialty }}</small></span>
                </a>
                <hr>
                <div class="small d-flex justify-content-between"><span class="text-muted">{{ __('visits.customer_account') }}</span>
                    @if ($visit->customer)
                        <a href="{{ route('admin.customers.show', $visit->customer) }}">{{ $visit->customer->name }} <i class="bi bi-box-arrow-up-right"></i></a>
                    @else
                        <span>—</span>
                    @endif
                </div>
                <div class="small d-flex justify-content-between mt-1"><span class="text-muted">{{ __('orders.date') }}</span><bdi dir="ltr">{{ $visit->created_at->format('d/m/Y H:i') }}</bdi></div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-clock-history text-primary me-1"></i> {{ __('visits.previous_visits') }}</h5>
                @forelse ($history as $h)
                    <a href="{{ route('admin.visits.show', $h) }}" class="dr-follow">
                        <span class="dr-date"><b>{{ $h->visit_date->format('d') }}</b>{{ $h->visit_date->translatedFormat('M y') }}</span>
                        <span class="min-w-0">
                            <small class="d-block text-truncate text-body">{{ $h->diagnosis }}</small>
                            <small class="text-muted">{{ __('visits.rx_doctor', ['name' => $h->doctor->name]) }}</small>
                        </span>
                    </a>
                @empty
                    <p class="text-muted small mb-0">—</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
