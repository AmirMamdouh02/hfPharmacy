@extends('admin.layouts.app')

@use('App\Models\Consultation')

@section('title', __('consultations.inbox'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('consultations.consultations') }}</li>
@endsection

@php $tab = fn (?string $s) => route('admin.consultations.index', array_filter(['status' => $s, 'q' => $q])); @endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="status-tabs">
        <a href="{{ $tab(null) }}" class="status-tab {{ $status ? '' : 'active' }}">{{ __('products.all') }} <span class="count">{{ $counts->sum() }}</span></a>
        @foreach (array_keys(Consultation::STATUS_COLORS) as $s)
            <a href="{{ $tab($s) }}" class="status-tab {{ $status === $s ? 'active' : '' }}">{{ __('consultations.status_'.$s) }} <span class="count">{{ $counts[$s] ?? 0 }}</span></a>
        @endforeach
    </div>
    <form method="GET" class="d-flex gap-2">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.search') }}">
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body pt-3">
        @if ($consultations->isEmpty())
            <div class="text-center text-muted py-5"><i class="bi bi-chat-heart fs-1 d-block mb-2"></i>{{ __('consultations.none') }}</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('consultations.customer') }}</th>
                            <th>{{ __('consultations.topic') }}</th>
                            <th>{{ __('consultations.message') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th>{{ __('orders.created_at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($consultations as $c)
                            <tr class="clickable-row" onclick="location.href='{{ route('admin.consultations.show', $c) }}'">
                                <td><a href="{{ route('admin.consultations.show', $c) }}" class="fw-bold"><bdi>{{ $c->code }}</bdi></a></td>
                                <td>
                                    <div class="fw-semibold text-navy">{{ $c->user->name }}</div>
                                    <div class="small text-muted"><bdi>{{ $c->phone }}</bdi> · <i class="bi {{ ['site' => 'bi-person-circle', 'call' => 'bi-telephone', 'whatsapp' => 'bi-whatsapp'][$c->contact_method] }}"></i></div>
                                </td>
                                <td><span class="text-nowrap"><i class="bi {{ Consultation::TOPICS[$c->topic] ?? 'bi-chat' }} text-primary"></i> {{ __('consultations.topics.'.$c->topic) }}</span></td>
                                <td class="small text-muted" style="max-width: 320px">{{ \Illuminate\Support\Str::limit($c->message, 90) }} @if ($c->attachment)<i class="bi bi-paperclip"></i>@endif</td>
                                <td><span class="badge bg-{{ Consultation::STATUS_COLORS[$c->status] }}">{{ __('consultations.status_'.$c->status) }}</span></td>
                                <td class="small text-muted text-nowrap">{{ $c->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center">{{ $consultations->links() }}</div>
        @endif
    </div>
</div>
@endsection
