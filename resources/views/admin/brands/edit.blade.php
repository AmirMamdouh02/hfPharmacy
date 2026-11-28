@extends('admin.layouts.app')

@section('title', __('catalog.brands.edit').': '.$brand->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.brands.index') }}">{{ __('catalog.brands.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $brand->name }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-pencil-square me-1 text-primary"></i> {{ __('catalog.brands.edit') }}</span>
                    <a href="{{ route('admin.products.index', ['brand_id' => $brand->id]) }}" class="badge bg-primary-subtle text-primary text-decoration-none fs-6 fw-normal">
                        {{ __('catalog.brands.products_link', ['count' => $brand->products_count]) }}
                    </a>
                </h5>
                <form method="POST" action="{{ route('admin.brands.update', $brand) }}" enctype="multipart/form-data" novalidate>
                    @csrf @method('PUT')
                    @include('admin.brands._form')
                </form>
                <a href="{{ route('admin.brands.index') }}" class="btn btn-light w-100 mt-2">{{ __('products.cancel') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
