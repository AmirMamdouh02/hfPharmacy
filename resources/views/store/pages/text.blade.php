@extends('store.layouts.app')

@php
    $title = __('pages.'.$key);
    $section = __('pages.sections.'.$key);
@endphp

@section('title', $title)
@section('description', $section['intro'])

@section('content')
<x-store.page-shell :page="$page" :title="$title" :intro="$section['intro']">
    <div class="page-card">
        @foreach ($section['blocks'] as $i => $block)
            <div class="text-block">
                <span class="tb-num">{{ $i + 1 }}</span>
                <div>
                    <h2 class="h5">{{ $block['title'] }}</h2>
                    <p>{{ $block['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
    @include('store.pages._help')
</x-store.page-shell>
@endsection
