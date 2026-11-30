@extends('admin.layouts.app')

@section('title', __('staff.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('staff.title') }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('staff.add') }}</a>
@endsection

@php $isAdmin = auth()->user()->isAdmin(); @endphp

@section('content')
<div class="staff-page">

    @unless ($isAdmin)
        <div class="alert alert-info d-flex align-items-center gap-2 py-2">
            <i class="bi bi-shop"></i> {{ __('staff.manager_scope', ['branch' => auth()->user()->branch?->name]) }}
        </div>
    @endunless

    @foreach ($branchesWithoutManager as $b)
        <div class="alert alert-light border d-flex align-items-center gap-2 py-2 flex-wrap">
            <i class="bi bi-person-workspace text-primary"></i> {{ __('staff.warn_no_manager', ['branch' => $b->name]) }}
            <a href="{{ route('admin.staff.create', ['role' => 'manager', 'branch_id' => $b->id]) }}" class="btn btn-sm btn-outline-primary ms-auto">{{ __('staff.add_manager') }}</a>
        </div>
    @endforeach

    @if ($withoutBranch > 0)
        <div class="alert alert-warning d-flex align-items-center gap-2 py-2">
            <i class="bi bi-exclamation-triangle"></i> {{ __('staff.warn_no_branch', ['count' => $withoutBranch]) }}
        </div>
    @endif

    @error('staff')
        <div class="alert alert-danger py-2"><i class="bi bi-exclamation-octagon"></i> {{ $message }}</div>
    @enderror

    <div class="card">
        <div class="card-body pt-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small text-muted mb-1">{{ __('admin.search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('customers.search_placeholder') }}">
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('staff.fields.role') }}</label>
                    <select name="role" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        @if ($isAdmin)
                            <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>{{ __('admin.role_admin') }}</option>
                            <option value="manager" @selected(($filters['role'] ?? '') === 'manager')>{{ __('admin.role_manager') }}</option>
                            <option value="doctor" @selected(($filters['role'] ?? '') === 'doctor')>{{ __('admin.role_doctor') }}</option>
                        @endif
                        <option value="pharmacist" @selected(($filters['role'] ?? '') === 'pharmacist')>{{ __('admin.role_pharmacist') }}</option>
                        <option value="courier" @selected(($filters['role'] ?? '') === 'courier')>{{ __('admin.role_courier') }}</option>
                    </select>
                </div>
                @if ($isAdmin)
                <div class="col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('admin.branch') }}</label>
                    <select name="branch_id" class="form-select">
                        <option value="">{{ __('admin.all_branches') }}</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" @selected(($filters['branch_id'] ?? '') == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('products.filter') }}</button>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body pt-3">
            <div class="table-responsive">
                <table class="table align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('staff.member') }}</th>
                            <th>{{ __('customers.contact') }}</th>
                            <th>{{ __('staff.fields.role') }}</th>
                            <th>{{ __('admin.branch') }}</th>
                            <th>{{ __('staff.permissions') }}</th>
                            <th>{{ __('staff.activity') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th class="text-end">{{ __('products.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($staff as $m)
                            <tr class="{{ $m->is_active ? '' : 'opacity-50' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle {{ $m->isAdmin() ? 'avatar-admin' : '' }}">{{ mb_substr($m->name, 0, 1) }}</span>
                                        <div>
                                            <div class="fw-semibold text-navy">{{ $m->name }}</div>
                                            @if ($m->is(auth()->user()))<span class="badge bg-light text-dark border">{{ __('staff.you') }}</span>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="small">
                                    <div><bdi>{{ $m->email }}</bdi></div>
                                    <div class="text-muted"><bdi>{{ $m->phone }}</bdi></div>
                                </td>
                                <td><span class="badge bg-{{ match ($m->role) { 'admin' => 'primary', 'manager' => 'success', 'courier' => 'warning', 'doctor' => 'danger', default => 'info' } }}">{{ __('admin.role_'.$m->role) }}</span></td>
                                <td class="small">
                                    @if ($m->isAdmin())
                                        <span class="text-muted">{{ __('admin.all_branches') }}</span>
                                    @elseif ($m->isDoctor() && ! $m->branch)
                                        <span class="text-muted">—</span>
                                    @elseif ($m->branch)
                                        {{ $m->branch->name }}
                                    @else
                                        <span class="badge bg-warning text-dark">{{ __('staff.no_branch') }}</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if ($m->isAdmin())
                                        <span class="text-muted">{{ __('staff.perm_all') }}</span>
                                    @elseif ($m->isCourier())
                                        <span class="text-muted">{{ __('staff.perm_courier') }}</span>
                                    @elseif ($m->isDoctor())
                                        <a href="{{ route('admin.doctors.show', $m) }}" class="text-muted">{{ __('staff.perm_doctor') }}</a>
                                    @else
                                        <div class="perm-icons">
                                            @foreach (\App\Support\Permissions::ALL as $key => $icon)
                                                @if (in_array($key, \App\Support\Permissions::forRole($m->role), true))
                                                    <i class="bi {{ $icon }} {{ $m->hasPermission($key) ? 'on' : '' }}" title="{{ __('staff.perm.'.$key) }}"></i>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ __('staff.activity_line', ['orders' => $m->status_changes_count, 'rx' => $m->reviewed_prescriptions_count]) }}
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.staff.toggle', $m) }}">
                                        @csrf @method('PATCH')
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" @checked($m->is_active) onchange="this.form.submit()"
                                                   @disabled($m->is(auth()->user()) || (! $isAdmin && ! in_array($m->role, ['pharmacist', 'courier'], true))) title="{{ __('products.toggle') }}">
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    @if ($isAdmin || in_array($m->role, ['pharmacist', 'courier'], true))
                                        <a href="{{ route('admin.staff.edit', $m) }}" class="btn btn-sm btn-outline-primary" title="{{ __('products.edit') }}"><i class="bi bi-pencil"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted">{{ __('admin.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
