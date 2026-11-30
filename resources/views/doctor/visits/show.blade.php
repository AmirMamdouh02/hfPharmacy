@extends('doctor.layouts.app')

@section('title', $visit->number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctor.visits.index') }}">{{ __('visits.my_visits') }}</a></li>
    <li class="breadcrumb-item active">{{ $visit->number }}</li>
@endsection

@section('actions')
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> {{ __('visits.print') }}</button>
        <a href="{{ route('doctor.visits.edit', $visit) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> {{ __('visits.edit') }}</a>
        <a href="{{ route('doctor.visits.create', ['patient' => $visit->id]) }}" class="btn btn-light"><i class="bi bi-plus-circle"></i> {{ __('visits.new_same_patient') }}</a>
    </div>
@endsection

@section('content')
<div class="row g-3 rx-page">
    <div class="col-xl-8">
        @include('doctor.partials.prescription')
    </div>
    <div class="col-xl-4 no-print">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-clock-history text-primary me-1"></i> {{ __('visits.previous_visits') }}</h5>
                @forelse ($history as $h)
                    <a href="{{ route('doctor.visits.show', $h) }}" class="dr-follow">
                        <span class="dr-date"><b>{{ $h->visit_date->format('d') }}</b>{{ $h->visit_date->translatedFormat('M y') }}</span>
                        <span class="min-w-0"><small class="d-block text-truncate text-body">{{ $h->diagnosis }}</small></span>
                    </a>
                @empty
                    <p class="text-muted small mb-0">—</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@if (request()->boolean('print'))
    @push('scripts')
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endpush
@endif
