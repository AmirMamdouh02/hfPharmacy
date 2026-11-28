@extends('admin.layouts.app')

@section('title', __('catalog.brands.title'))

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('admin.catalog') }}</li>
    <li class="breadcrumb-item active">{{ __('catalog.brands.title') }}</li>
@endsection

@section('content')
<div class="row">

    {{-- List --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body pt-3">
                <form method="GET" class="d-flex gap-2 mb-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('catalog.brands.search') }}">
                    </div>
                    <button class="btn btn-primary">{{ __('admin.search') }}</button>
                    @if ($q !== '')
                        <a href="{{ route('admin.brands.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                    @endif
                </form>

                <div class="table-responsive">
                    <table class="table align-middle products-table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('catalog.brands.brand') }}</th>
                                <th>{{ __('catalog.products_count') }}</th>
                                <th>{{ __('products.status') }}</th>
                                <th class="text-end">{{ __('products.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($brands as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($item->logo_url)
                                                <img src="{{ $item->logo_url }}" alt="" class="brand-logo">
                                            @else
                                                <span class="brand-logo brand-initials">{{ mb_strtoupper(mb_substr($item->name_en, 0, 2)) }}</span>
                                            @endif
                                            <div>
                                                <div class="fw-semibold text-navy">{{ $item->name }}</div>
                                                <div class="small text-muted"><bdi>{{ app()->getLocale() === 'ar' ? $item->name_en : $item->name_ar }}</bdi></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.products.index', ['brand_id' => $item->id]) }}" class="badge bg-primary-subtle text-primary text-decoration-none">{{ $item->products_count }}</a>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.brands.toggle', $item) }}">
                                            @csrf @method('PATCH')
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" role="switch" @checked($item->is_active) onchange="this.form.submit()" title="{{ __('products.toggle') }}">
                                            </div>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.brands.edit', $item) }}" class="btn btn-sm btn-outline-primary" title="{{ __('products.edit') }}"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('admin.brands.destroy', $item) }}" class="d-inline"
                                              onsubmit="return confirm(@js(__('catalog.confirm_delete', ['name' => $item->name])))">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="{{ __('products.delete') }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-5">{{ __('admin.no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $brands->links() }}</div>
            </div>
        </div>
    </div>

    {{-- Quick add --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-plus-circle me-1 text-primary"></i> {{ __('catalog.brands.add') }}</h5>
                <form method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @include('admin.brands._form')
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
