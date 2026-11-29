@extends('store.layouts.app')

@section('title', __('consultations.my_consultations'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="page-title"><span class="pt-icon"><i class="bi bi-chat-heart"></i></span>{{ __('consultations.my_consultations') }}</h1>
                <a href="{{ route('store.consultations') }}#ask" class="btn btn-accent"><i class="bi bi-plus-lg"></i> {{ __('consultations.ask_now') }}</a>
            </div>

            @if ($consultations->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-chat-heart"></i></span>
                    <h5>{{ __('consultations.no_consultations') }}</h5>
                    <p class="text-muted">{{ __('consultations.no_consultations_text') }}</p>
                    <a href="{{ route('store.consultations') }}#ask" class="btn btn-primary">{{ __('consultations.ask_now') }}</a>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($consultations as $c)
                        @php $color = \App\Models\Consultation::STATUS_COLORS[$c->status]; @endphp
                        <a href="{{ route('store.account.consultations.show', $c) }}" class="order-card status-{{ $color }}">
                            <span class="oc-icon bg-{{ $color }}-subtle text-{{ $color }}"><i class="bi {{ \App\Models\Consultation::TOPICS[$c->topic] ?? 'bi-chat' }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-bold text-navy">{{ __('consultations.topics.'.$c->topic) }} <small class="text-muted fw-normal"><bdi>{{ $c->code }}</bdi></small></div>
                                        <div class="small text-muted text-truncate">{{ \Illuminate\Support\Str::limit($c->message, 90) }}</div>
                                    </div>
                                    <span class="badge rounded-pill bg-{{ $color }}">{{ __('consultations.status_'.$c->status) }}</span>
                                </div>
                                <div class="small text-muted mt-1">{{ $c->created_at->translatedFormat('d M Y – H:i') }}</div>
                            </div>
                            <i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} oc-go"></i>
                        </a>
                    @endforeach
                </div>
                <div class="mt-3 d-flex justify-content-center">{{ $consultations->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
