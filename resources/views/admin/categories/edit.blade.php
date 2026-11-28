@extends('admin.layouts.app')

@section('title', __('catalog.categories.edit').': '.$category->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">{{ __('catalog.categories.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $category->name }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-pencil-square me-1 text-primary"></i> {{ __('catalog.categories.edit') }}</h5>
                <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" novalidate>
                    @csrf @method('PUT')
                    @include('admin.categories._form')
                </form>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-light w-100 mt-2">{{ __('products.cancel') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
