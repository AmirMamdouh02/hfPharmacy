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
@php $waiting = $product->stockAlerts()->whereNull('notified_at')->count(); @endphp
@if ($waiting)
    <div class="alert alert-info d-flex align-items-center gap-2"><i class="bi bi-bell"></i> {{ __('products.waiting_customers', ['count' => $waiting]) }}</div>
@endif
    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.products._form')
    </form>
@endsection
