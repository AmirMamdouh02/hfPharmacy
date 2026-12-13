@extends('store.layouts.app')

@php
    $storeName = \App\Models\Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand');
    $author = $post->author?->name ?: __('blog.by_team');
    $url = route('store.blog.show', $post->slug);
    $storeLogo = \App\Support\ImageField::url(\App\Models\Setting::get('store_logo'));
@endphp

@section('title', $post->title)
@section('description', $post->summary(158))
@section('og_type', 'article')
@if ($post->coverUrl())
    @section('og_image', $post->coverUrl())
@endif

@push('meta')
    <meta property="article:published_time" content="{{ $post->published_at->toAtomString() }}">
    <meta property="article:modified_time" content="{{ $post->updated_at->toAtomString() }}">
    <meta property="article:section" content="{{ __('blog.categories.'.$post->category) }}">
    <meta property="article:author" content="{{ $author }}">
    <meta name="author" content="{{ $author }}">
    <meta name="twitter:label1" content="{{ __('blog.reading_time_label') }}">
    <meta name="twitter:data1" content="{{ trans_choice('blog.minutes', $post->readingMinutes(), ['count' => $post->readingMinutes()]) }}">
@endpush

@push('jsonld')
    {{ \App\Support\Seo::jsonLd(['@graph' => [
        array_filter([
            '@type' => 'BlogPosting',
            'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
            'description' => $post->summary(158),
            'image' => [$post->coverUrl() ?: asset('images/og-default.png')],
            'datePublished' => $post->published_at->toAtomString(),
            'dateModified' => $post->updated_at->toAtomString(),
            'inLanguage' => app()->getLocale(),
            'wordCount' => str_word_count(strip_tags($post->html()), 0, 'ابتثجحخدذرزسشصضطظعغفقكلمنهويىةءأإآؤئ'),
            'timeRequired' => 'PT'.$post->readingMinutes().'M',
            'isPartOf' => ['@type' => 'Blog', 'name' => __('blog.title'), 'url' => \App\Support\Seo::localized(route('store.blog'))],
            'articleSection' => __('blog.categories.'.$post->category),
            'author' => ['@type' => $post->author ? 'Person' : 'Organization', 'name' => $author],
            'publisher' => ['@type' => 'Organization', 'name' => $storeName, 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => $storeLogo ?: asset('images/apple-touch-icon.png')]],
            'mainEntityOfPage' => \App\Support\Seo::localized($url),
        ]),
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('admin.home'), 'item' => \App\Support\Seo::localized(route('store.home'))],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('blog.blog'), 'item' => \App\Support\Seo::localized(route('store.blog'))],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => \App\Support\Seo::localized($url)],
            ],
        ],
    ]]) }}
@endpush

@section('content')
<article class="article">
    <header class="article-head">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('store.blog') }}">{{ __('blog.blog') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('store.blog', ['category' => $post->category]) }}">{{ __('blog.categories.'.$post->category) }}</a></li>
                </ol>
            </nav>
            <a href="{{ route('store.blog', ['category' => $post->category]) }}" class="article-cat"><i class="bi {{ \App\Models\Post::CATEGORIES[$post->category] ?? 'bi-journal' }}"></i> {{ __('blog.categories.'.$post->category) }}</a>
            <h1>{{ $post->title }}</h1>
            @if ($post->excerpt)<p class="article-lead">{{ $post->excerpt }}</p>@endif
            <div class="article-meta">
                <span class="am-avatar"><i class="bi bi-person-badge"></i></span>
                <span><strong>{{ __('blog.by', ['name' => $author]) }}</strong><small>{{ __('blog.published', ['date' => $post->published_at->translatedFormat('d F Y')]) }} · {{ trans_choice('blog.minutes', $post->readingMinutes(), ['count' => $post->readingMinutes()]) }}</small></span>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">
                @if ($post->coverUrl())
                    <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" class="article-cover" fetchpriority="high">
                @endif
                <div class="article-body" dir="auto">{!! $post->html() !!}</div>

                <div class="pd-disclaimer small text-muted"><i class="bi bi-info-circle"></i> {{ __('blog.disclaimer') }}</div>

                <div class="pd-share mt-4">
                    {{ __('blog.share') }}:
                    <a href="https://wa.me/?text={{ urlencode($post->title.' - '.$url) }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <button type="button" data-copy-link="{{ $url }}" aria-label="{{ __('store.copy_link') }}"><i class="bi bi-link-45deg"></i></button>
                </div>

                @include('store.consultations._cta', ['title' => __('blog.ask_cta_title'), 'text' => __('blog.ask_cta_text')])
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="pd-section">
                <h2 class="h5 fw-bold text-navy mb-3">{{ __('blog.related') }}</h2>
                <div class="post-grid">
                    @foreach ($related as $r)
                        @include('store.blog._card', ['post' => $r])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection
