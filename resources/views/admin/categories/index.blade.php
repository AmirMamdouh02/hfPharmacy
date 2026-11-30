@extends('admin.layouts.app')

@section('title', __('catalog.categories.title'))

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('admin.catalog') }}</li>
    <li class="breadcrumb-item active">{{ __('catalog.categories.title') }}</li>
@endsection

@section('content')
<div class="row">

    {{-- List --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body pt-3">
                <div class="table-responsive">
                    <table class="table align-middle products-table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('catalog.categories.category') }}</th>
                                <th>{{ __('catalog.products_count') }}</th>
                                <th>{{ __('catalog.points_col') }}</th>
                                <th>{{ __('catalog.fields.sort_order') }}</th>
                                <th>{{ __('products.status') }}</th>
                                <th class="text-end">{{ __('products.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $parent)
                                @foreach ([$parent, ...$parent->children] as $cat)
                                    @php $isChild = $cat->parent_id !== null; @endphp
                                    <tr class="{{ $isChild ? 'child-row' : 'parent-row' }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-2 {{ $isChild ? 'ps-4' : '' }}">
                                                @if ($isChild)
                                                    <i class="bi bi-arrow-return-left text-muted tree-arrow"></i>
                                                @endif
                                                @if ($cat->image_url)
                                                    <img src="{{ $cat->image_url }}" alt="" class="product-thumb-img">
                                                @else
                                                    <span class="product-thumb"><i class="bi {{ $cat->icon ?: ($isChild ? ($parent->icon ?: 'bi-folder') : 'bi-folder') }}"></i></span>
                                                @endif
                                                <div>
                                                    <div class="fw-semibold text-navy">{{ $cat->name }}</div>
                                                    <div class="small text-muted"><bdi>{{ app()->getLocale() === 'ar' ? $cat->name_en : $cat->name_ar }}</bdi></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.products.index', ['category_id' => $cat->id]) }}" class="badge bg-primary-subtle text-primary text-decoration-none">
                                                {{ $cat->products_count }}
                                                @if (! $isChild && $parent->children->isNotEmpty())
                                                    + {{ $parent->children->sum('products_count') }}
                                                @endif
                                            </a>
                                        </td>
                                        <td>
                                            @php
                                                $cat->setRelation('parent', $isChild ? $parent : null);
                                                $rate = \App\Services\Loyalty::rateFor($cat);
                                                $rateTxt = rtrim(rtrim(number_format($rate, 2), '0'), '.');
                                            @endphp
                                            @if ($cat->points_per_egp !== null)
                                                <span class="badge {{ $rate > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}" title="{{ __('catalog.points_custom') }}"><i class="bi bi-stars"></i> {{ $rateTxt }}</span>
                                            @else
                                                <span class="small text-muted" title="{{ $isChild && $parent->points_per_egp !== null ? __('catalog.points_from_parent') : __('catalog.points_from_settings') }}">{{ $rateTxt }} <i class="bi bi-arrow-return-left"></i></span>
                                            @endif
                                        </td>
                                        <td class="text-muted">{{ $cat->sort_order }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">
                                                @csrf @method('PATCH')
                                                <div class="form-check form-switch m-0">
                                                    <input class="form-check-input" type="checkbox" role="switch" @checked($cat->is_active) onchange="this.form.submit()" title="{{ __('products.toggle') }}">
                                                </div>
                                            </form>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('admin.categories.edit', $cat) }}" class="btn btn-sm btn-outline-primary" title="{{ __('products.edit') }}"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" class="d-inline"
                                                  onsubmit="return confirm(@js(__('catalog.confirm_delete', ['name' => $cat->name])))">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="{{ __('products.delete') }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5">{{ __('admin.no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick add --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-plus-circle me-1 text-primary"></i> {{ __('catalog.categories.add') }}</h5>
                <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @include('admin.categories._form')
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
