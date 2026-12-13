@extends('store.layouts.app')

@php
    $title = __('pages.contact');
    $hotline = \App\Models\Setting::get('hotline');
    $wa = \App\Models\Setting::get('whatsapp');
    $email = \App\Models\Setting::get('email');
    $waLink = $wa ? 'https://wa.me/'.(str_starts_with($wa, '0') ? '2'.$wa : ltrim($wa, '+')) : null;
@endphp

@section('title', $title)
@section('description', __('pages.still_need_help_text').' '.$branches->pluck('name')->implode(app()->getLocale() === 'ar' ? '، ' : ', '))

@push('jsonld')
    {{ \App\Support\Seo::jsonLd(['@graph' => $branches->map(fn ($b) => \App\Support\Seo::branchSchema($b, (\App\Models\Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand'))))->values()->all()]) }}
@endpush

@section('content')
<x-store.page-shell page="contact" :title="$title" :intro="__('pages.still_need_help_text')">
    <div class="row g-3 mb-4">
        @if ($hotline)
            <div class="col-md-4">
                <a href="tel:{{ $hotline }}" class="contact-card"><i class="bi bi-telephone bg-primary-subtle text-primary"></i><span><small>{{ __('pages.call_us') }}</small><strong><bdi>{{ $hotline }}</bdi></strong></span></a>
            </div>
        @endif
        @if ($waLink)
            <div class="col-md-4">
                <a href="{{ $waLink }}" target="_blank" rel="noopener" class="contact-card"><i class="bi bi-whatsapp bg-success-subtle text-success"></i><span><small>{{ __('pages.whatsapp') }}</small><strong><bdi>{{ $wa }}</bdi></strong></span></a>
            </div>
        @endif
        @if ($email)
            <div class="col-md-4">
                <a href="mailto:{{ $email }}" class="contact-card"><i class="bi bi-envelope bg-warning-subtle text-warning"></i><span class="min-w-0"><small>{{ __('pages.email_us') }}</small><strong class="d-block text-truncate"><bdi>{{ $email }}</bdi></strong></span></a>
            </div>
        @endif
    </div>

    <h2 class="h5 fw-bold text-navy mb-3"><i class="bi bi-geo-alt text-primary"></i> {{ __('pages.visit_branch') }}</h2>
    <div class="row g-3">
        @foreach ($branches as $b)
            <div class="col-md-6">@include('store.partials.branch-card', ['b' => $b])</div>
        @endforeach
    </div>
</x-store.page-shell>
@endsection
