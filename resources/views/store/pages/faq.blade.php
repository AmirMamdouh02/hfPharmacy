@extends('store.layouts.app')

@php
    $title = __('pages.faq');
    $faq = __('pages.faq_page');
@endphp

@section('title', $title)
@section('description', $faq['meta'] ?? $faq['intro'])

@push('jsonld')
    {{ \App\Support\Seo::jsonLd([
        '@type' => 'FAQPage',
        'mainEntity' => collect($faq['items'])->map(fn ($i) => ['@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']]])->all(),
    ]) }}
@endpush

@section('content')
<x-store.page-shell page="faq" :title="$title" :intro="$faq['intro']">
    <div class="page-card">
        <div class="accordion faq" id="faqAll">
            @foreach ($faq['items'] as $i => $item)
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#q-{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}">{{ $item['q'] }}</button>
                    </h2>
                    <div id="q-{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#faqAll">
                        <div class="accordion-body">{{ $item['a'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @include('store.pages._help')
</x-store.page-shell>
@endsection
