@extends('doctor.layouts.app')

@section('title', __('visits.my_visits'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('visits.my_visits') }}</li>
@endsection

@section('actions')
    <a href="{{ route('doctor.visits.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> {{ __('visits.new') }}</a>
@endsection

@section('content')
    @include('doctor.partials.visit-filters', ['action' => route('doctor.visits.index'), 'doctors' => null])
    @include('doctor.partials.visits-table', ['showRoute' => 'doctor.visits.show', 'showDoctor' => false])
@endsection
