@extends('store.layouts.app')

@php
    $title = ($category ? __('blog.categories.'.$category).' | '.__('blog.title') : __('blog.title'))
        .($posts->currentPage() > 1 ? ' - '.__('store.page_n', ['n' => $posts->currentPage()]) : '');
    $featured = (! $category && $q === '' && $posts->currentPage() === 1) ? $posts->first() : null;
    $list = $featured ? $posts->slice(1) : $posts;
@endphp

@section('title', $title)
@section('description', $category ? __('blog.category_meta', ['category' => __('blog.categories.'.$category), 'store' => \App\Models\Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand')]) : __('blog.subtitle'))
@if ($q !== '')
    @section('robots', 'noindex, follow')
@endif

@push('jsonld')
    {{ \App\Support\Seo::jsonLd([
        '@type' => 'Blog',
        'name' => __('blog.title'),
        'url' => \App\Support\Seo::localized(route('store.blog')),
        'blogPost' => $posts->map(fn ($p) => [
            '@type' => 'BlogPosting',
            'headline' => $p->title,
            'url' => \App\Support\Seo::localized(route('store.blog.show', $p->slug)),
            'datePublished' => $p->published_at->toAtomString(),
        ])->values()->all(),
    ]) }}
@endpush

@section('content')
<section class="blog-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('blog.blog') }}</li>
            </ol>
        </nav>
        <div class="row align-items-end g-3">
            <div class="col-lg-7">
                <h1><i class="bi bi-journal-medical"></i> {{ __('blog.title') }}</h1>
                <p>{{ __('blog.subtitle') }}</p>
            </div>
            <div class="col-lg-5">
                <form method="GET" action="{{ route('store.blog') }}" class="blog-search" role="search">
                    @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('blog.search') }}" aria-label="{{ __('blog.search') }}">
                </form>
            </div>
        </div>
        <div class="blog-cats">
            <a href="{{ route('store.blog', array_filter(['q' => $q])) }}" class="{{ $category ? '' : 'active' }}">{{ __('blog.all') }}</a>
            @foreach (\App\Models\Post::CATEGORIES as $key => $icon)
                @if ($counts[$key] ?? 0)
                    <a href="{{ route('store.blog', array_filter(['category' => $key, 'q' => $q])) }}" class="{{ $category === $key ? 'active' : '' }}"><i class="bi {{ $icon }}"></i> {{ __('blog.categories.'.$key) }} <small>{{ $counts[$key] }}</small></a>
                @endif
            @endforeach
        </div>
    </div>
</section>

<div class="container pb-4">
    @if ($posts->isEmpty())
        <div class="empty-state empty-card">
            <span class="empty-icon"><i class="bi bi-journal-text"></i></span>
            <h5>{{ __('blog.empty') }}</h5>
            <p class="text-muted">{{ __('blog.empty_text') }}</p>
            @if ($category || $q !== '')<a href="{{ route('store.blog') }}" class="btn btn-primary">{{ __('blog.all') }}</a>@endif
        </div>
    @else
        @if ($featured)
            <div class="mb-4">@include('store.blog._card', ['post' => $featured, 'big' => true])</div>
        @endif
        <div class="post-grid">
            @foreach ($list as $post)
                @include('store.blog._card', ['post' => $post])
            @endforeach
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $posts->links() }}</div>
    @endif

    @include('store.consultations._cta')
</div>
@endsection
