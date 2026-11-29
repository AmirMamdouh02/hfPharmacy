@extends('store.layouts.app')

@section('title', __('account.my_prescriptions'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="page-title"><span class="pt-icon"><i class="bi bi-file-earmark-medical"></i></span>{{ __('account.my_prescriptions') }}</h1>
                <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-primary"><i class="bi bi-cloud-arrow-up"></i> {{ __('account.upload_rx') }}</a>
            </div>

            @if ($prescriptions->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-file-earmark-medical"></i></span>
                    <h5>{{ __('account.no_rx') }}</h5>
                    <p class="text-muted">{{ __('account.no_rx_text') }}</p>
                </div>
            @else
                <div class="row g-3">
                    @foreach ($prescriptions as $rx)
                        <div class="col-md-6">
                            <div class="rx-card">
                                <a href="{{ route('store.account.prescriptions.image', $rx) }}" target="_blank" class="rx-thumb">
                                    <img src="{{ route('store.account.prescriptions.image', $rx) }}" alt="{{ $rx->code }}" loading="lazy">
                                </a>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between">
                                        <strong class="text-navy"><bdi>{{ $rx->code }}</bdi></strong>
                                        <span class="badge bg-{{ $rx->statusColor() }}">{{ __('prescriptions.status_'.$rx->status) }}</span>
                                    </div>
                                    <div class="small text-muted">{{ $rx->created_at->translatedFormat('d M Y – H:i') }}</div>
                                    @if ($rx->branch)<div class="small text-muted">{{ $rx->branch->name }}</div>@endif
                                    @if ($rx->status === 'rejected' && $rx->pharmacist_notes)
                                        <div class="small text-danger mt-1"><i class="bi bi-info-circle"></i> {{ $rx->pharmacist_notes }}</div>
                                    @endif
                                    @if ($rx->order)
                                        <a href="{{ route('store.account.order', $rx->order) }}" class="small fw-bold"><i class="bi bi-bag"></i> <bdi>{{ $rx->order->number }}</bdi></a>
                                    @elseif (in_array($rx->status, ['pending', 'reviewing'], true))
                                        <div class="small text-muted mt-1">{{ __('account.rx_waiting') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3">{{ $prescriptions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
