@extends('admin.layouts.app')

@use('App\Models\Prescription')

@section('title', __('prescriptions.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('prescriptions.title') }}</li>
@endsection

@php
    $isAdmin = auth()->user()->isAdmin();
    $current = $filters['status'] ?? null;
    $tabUrl = fn (?string $status) => route('admin.prescriptions.index', array_filter(array_merge($filters, ['status' => $status, 'page' => null]), fn ($v) => $v !== null && $v !== ''));
@endphp

@section('content')
<div class="prescriptions-page">

    @unless ($isAdmin)
        <div class="alert alert-info d-flex align-items-center gap-2 py-2">
            <i class="bi bi-shop"></i> {{ __('prescriptions.branch_scope', ['branch' => auth()->user()->branch?->name ?? '—']) }}
        </div>
    @endunless

    <div class="status-tabs mb-3">
        <a href="{{ $tabUrl(null) }}" class="status-tab {{ $current ? '' : 'active' }}">
            {{ __('products.all') }} <span class="count">{{ $statusCounts->sum() }}</span>
        </a>
        @foreach (Prescription::STATUSES as $status)
            <a href="{{ $tabUrl($status) }}" class="status-tab {{ $current === $status ? 'active' : '' }}">
                <i class="bi {{ Prescription::STATUS_ICONS[$status] }}"></i>
                {{ __('prescriptions.status_'.$status) }}
                <span class="count">{{ $statusCounts[$status] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <form method="GET" class="row g-2 align-items-end">
                @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
                <div class="col-md-{{ $isAdmin ? 6 : 9 }}">
                    <label class="form-label small text-muted mb-1">{{ __('admin.search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('prescriptions.search_placeholder') }}">
                    </div>
                </div>
                @if ($isAdmin)
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">{{ __('admin.branch') }}</label>
                        <select name="branch_id" class="form-select">
                            <option value="">{{ __('admin.all_branches') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('products.filter') }}</button>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.prescriptions.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('prescriptions.code') }}</th>
                            <th>{{ __('admin.customer') }}</th>
                            <th>{{ __('admin.branch') }}</th>
                            <th>{{ __('prescriptions.uploaded') }}</th>
                            <th>{{ __('prescriptions.reviewer') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($prescriptions as $rx)
                            @php $waiting = in_array($rx->status, ['pending', 'reviewing'], true); @endphp
                            <tr class="clickable-row" data-href="{{ route('admin.prescriptions.show', $rx) }}">
                                <td><a href="{{ route('admin.prescriptions.show', $rx) }}" class="fw-bold"><bdi>{{ $rx->code }}</bdi></a></td>
                                <td>
                                    <div class="fw-semibold text-navy">{{ $rx->user->name }}</div>
                                    <div class="small text-muted"><bdi>{{ $rx->user->phone }}</bdi></div>
                                </td>
                                <td class="small">{{ $rx->branch?->name ?? __('prescriptions.no_branch') }}</td>
                                <td class="small text-nowrap">
                                    {{ $rx->created_at->translatedFormat('d M – H:i') }}
                                    <div class="{{ $waiting && $rx->created_at->lt(now()->subHour()) ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        {{ $rx->created_at->diffForHumans() }}
                                    </div>
                                </td>
                                <td class="small">{{ $rx->reviewer?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge bg-{{ $rx->statusColor() }}">{{ __('prescriptions.status_'.$rx->status) }}</span>
                                    @if ($rx->order)
                                        <div class="small"><a href="{{ route('admin.orders.show', $rx->order) }}"><bdi>{{ $rx->order->number }}</bdi></a></div>
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ route('admin.prescriptions.show', $rx) }}" class="btn btn-sm btn-{{ $waiting ? 'primary' : 'outline-primary' }}">{{ $waiting ? __('prescriptions.review') : '' }} <i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2"></i>{{ __('prescriptions.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $prescriptions->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.clickable-row').forEach(row => row.addEventListener('click', (e) => {
        if (!e.target.closest('a, button, form')) window.location = row.dataset.href;
    }));
</script>
@endpush
