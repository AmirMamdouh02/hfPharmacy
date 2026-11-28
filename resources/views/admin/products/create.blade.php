@extends('admin.layouts.app')

@section('title', __('products.add'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('products.title') }}</a></li>
    <li class="breadcrumb-item active">{{ __('products.add') }}</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.products._form')
    </form>
@endsection
