@extends('admin.layouts.app')

@use('App\Models\Consultation')

@section('title', __('consultations.consultations').' '.$c->code)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.consultations.index') }}">{{ __('consultations.consultations') }}</a></li>
    <li class="breadcrumb-item active"><bdi>{{ $c->code }}</bdi></li>
@endsection

@php
    $phone = preg_replace('/\D/', '', $c->phone);
    $wa = str_starts_with($phone, '0') ? '2'.$phone : $phone;
@endphp

@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title d-flex align-items-center gap-2">
                    <i class="bi {{ Consultation::TOPICS[$c->topic] ?? 'bi-chat' }} text-primary"></i> {{ __('consultations.topics.'.$c->topic) }}
                    <span class="badge bg-{{ Consultation::STATUS_COLORS[$c->status] }} ms-auto">{{ __('consultations.status_'.$c->status) }}</span>
                </h5>
                <div class="small text-muted mb-2">
                    {{ __('consultations.for_'.$c->for_whom) }}@if ($c->age) · {{ __('consultations.age') }}: {{ $c->age }}@endif
                    · {{ $c->created_at->translatedFormat('d M Y – H:i') }} ({{ $c->created_at->diffForHumans() }})
                </div>
                <div class="p-3 rounded-3" style="background: var(--hf-bg); white-space: pre-line; line-height: 1.9">{{ $c->message }}</div>
                @if ($c->attachment)
                    <a href="{{ route('admin.consultations.attachment', $c) }}" target="_blank" class="d-inline-block mt-3">
                        <img src="{{ route('admin.consultations.attachment', $c) }}" alt="" style="max-height: 260px; max-width: 100%; border-radius: 12px; border: 1px solid var(--hf-line)">
                    </a>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-reply me-1 text-primary"></i> {{ __('consultations.reply') }}</h5>
                <form method="POST" action="{{ route('admin.consultations.reply', $c) }}">
                    @csrf
                    <textarea name="reply" rows="7" class="form-control @error('reply') is-invalid @enderror" placeholder="{{ __('consultations.reply_placeholder') }}">{{ old('reply', $c->reply) }}</textarea>
                    @error('reply')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                        <small class="text-muted"><i class="bi bi-info-circle"></i> {{ __('consultations.reply_note') }}</small>
                        <button class="btn btn-primary"><i class="bi bi-send"></i> {{ $c->reply ? __('consultations.update_reply') : __('consultations.send_reply') }}</button>
                    </div>
                </form>
                @if ($c->replied_at)
                    <div class="small text-muted mt-2">{{ __('consultations.replied_by', ['name' => $c->pharmacist?->name ?? '—']) }} · {{ $c->replied_at->translatedFormat('d M Y – H:i') }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-person me-1 text-primary"></i> {{ __('consultations.customer') }}</h5>
                <div class="fw-semibold text-navy">{{ $c->user->name }}</div>
                <div class="small text-muted mb-2">{{ __('consultations.contact_pref') }}: {{ __('consultations.contact_'.$c->contact_method) }}</div>
                <div class="d-flex gap-2">
                    <a href="tel:{{ $phone }}" class="btn btn-sm btn-light"><i class="bi bi-telephone"></i> <bdi>{{ $c->phone }}</bdi></a>
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i></a>
                </div>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.customers.show', $c->user) }}" class="small d-inline-block mt-2">{{ __('admin.customer') }} <i class="bi bi-box-arrow-up-right"></i></a>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-3 d-grid gap-2">
                @if ($c->status === 'new')
                    <form method="POST" action="{{ route('admin.consultations.take', $c) }}">@csrf
                        <button class="btn btn-outline-primary w-100"><i class="bi bi-hand-index"></i> {{ __('consultations.take') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.consultations.close', $c) }}">@csrf
                    <button class="btn btn-outline-secondary w-100"><i class="bi bi-{{ $c->status === 'closed' ? 'arrow-counterclockwise' : 'archive' }}"></i> {{ $c->status === 'closed' ? __('consultations.reopen') : __('consultations.close') }}</button>
                </form>
            </div>
        </div>

        @if ($previous->isNotEmpty())
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-clock-history me-1 text-primary"></i> {{ __('consultations.consultations') }}</h5>
                    @foreach ($previous as $p)
                        <a href="{{ route('admin.consultations.show', $p) }}" class="d-flex justify-content-between small py-1 border-top">
                            <span><bdi>{{ $p->code }}</bdi> · {{ __('consultations.topics.'.$p->topic) }}</span>
                            <span class="badge bg-{{ Consultation::STATUS_COLORS[$p->status] }}">{{ __('consultations.status_'.$p->status) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
