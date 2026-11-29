@extends('store.layouts.app')

@section('title', __('consultations.topics.'.$c->topic).' '.$c->code)

@php $color = \App\Models\Consultation::STATUS_COLORS[$c->status]; @endphp

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h1 class="page-title"><span class="pt-icon"><i class="bi {{ \App\Models\Consultation::TOPICS[$c->topic] ?? 'bi-chat' }}"></i></span>{{ __('consultations.topics.'.$c->topic) }}
                        <span class="badge rounded-pill bg-{{ $color }} fs-6 ms-1">{{ __('consultations.status_'.$c->status) }}</span></h1>
                    <div class="small text-muted mt-1"><bdi>{{ $c->code }}</bdi> · {{ $c->created_at->translatedFormat('d M Y – H:i') }}</div>
                </div>
                <a href="{{ route('store.account.consultations') }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i> {{ __('consultations.my_consultations') }}</a>
            </div>

            <div class="chat">
                <div class="chat-msg me">
                    <span class="chat-avatar"><i class="bi bi-person"></i></span>
                    <div class="chat-bubble">
                        <div class="chat-head">{{ __('consultations.your_question') }}
                            <small>· {{ __('consultations.for_'.$c->for_whom) }}@if ($c->age) · {{ __('consultations.age') }} {{ $c->age }}@endif</small>
                        </div>
                        <div class="chat-text">{!! nl2br(e($c->message)) !!}</div>
                        @if ($c->attachment)
                            <a href="{{ route('store.account.consultations.attachment', $c) }}" target="_blank" class="chat-attach">
                                <img src="{{ route('store.account.consultations.attachment', $c) }}" alt="{{ __('consultations.attachment') }}">
                            </a>
                        @endif
                    </div>
                </div>

                @if ($c->reply)
                    <div class="chat-msg them">
                        <span class="chat-avatar"><i class="bi bi-person-badge-fill"></i></span>
                        <div class="chat-bubble">
                            <div class="chat-head">{{ __('consultations.pharmacist_reply') }}
                                <small>· {{ $c->pharmacist ? __('consultations.replied_by', ['name' => $c->pharmacist->name]) : '' }} · {{ $c->replied_at?->translatedFormat('d M – H:i') }}</small>
                            </div>
                            <div class="chat-text">{!! nl2br(e($c->reply)) !!}</div>
                        </div>
                    </div>
                @else
                    <div class="chat-msg them waiting">
                        <span class="chat-avatar"><i class="bi bi-person-badge-fill"></i></span>
                        <div class="chat-bubble">
                            <span class="hx-typing dark"><i></i><i></i><i></i></span> {{ __('consultations.waiting_reply') }}
                        </div>
                    </div>
                @endif
            </div>

            <div class="pd-disclaimer small text-muted"><i class="bi bi-info-circle"></i> {{ __('consultations.disclaimer') }}</div>
            <div class="mt-3"><a href="{{ route('store.consultations') }}#ask" class="btn btn-accent"><i class="bi bi-plus-lg"></i> {{ __('consultations.ask_another') }}</a></div>
        </div>
    </div>
</div>
@endsection
