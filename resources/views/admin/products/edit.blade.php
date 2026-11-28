@extends('admin.layouts.app')

@section('title', __('products.edit').': '.$product->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('products.title') }}</a></li>
    <li class="breadcrumb-item active"><bdi>{{ $product->sku }}</bdi></li>
@endsection

@section('actions')
    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="d-inline"
          onsubmit="return confirm(@js(__('products.confirm_delete', ['name' => $product->name])))">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> {{ __('products.delete') }}</button>
    </form>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.products._form')
    </form>
@endsection
