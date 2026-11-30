@extends('admin.layouts.app')

@section('title', __('visits.all_visits'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.doctors.index') }}">{{ __('visits.doctors') }}</a></li>
    <li class="breadcrumb-item active">{{ __('visits.all_visits') }}</li>
@endsection

@section('content')
    @include('doctor.partials.visit-filters', ['action' => route('admin.visits.index'), 'doctors' => $doctors])
    @include('doctor.partials.visits-table', ['showRoute' => 'admin.visits.show', 'showDoctor' => true])
@endsection
