{{-- كارت مقال. المتغيرات: $post, $big (اختياري) --}}
@php $big ??= false; $url = route('store.blog.show', $post->slug); @endphp
<article class="post-card {{ $big ? 'big' : '' }}">
    <a href="{{ $url }}" class="post-cover" tabindex="-1" aria-hidden="true">
        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
        @else
            <span class="post-cover-art cat-{{ $post->category }}"><i class="bi {{ \App\Models\Post::CATEGORIES[$post->category] ?? 'bi-journal-text' }}"></i></span>
        @endif
        <span class="post-cat">{{ __('blog.categories.'.$post->category) }}</span>
    </a>
    <div class="post-body">
        <div class="post-meta">
            <span><i class="bi bi-calendar3"></i> {{ $post->published_at->translatedFormat('d M Y') }}</span>
            <span><i class="bi bi-clock"></i> {{ __('blog.min_read', ['count' => $post->readingMinutes()]) }}</span>
        </div>
        <h3 class="post-title"><a href="{{ $url }}">{{ $post->title }}</a></h3>
        <p class="post-excerpt">{{ $post->summary($big ? 220 : 130) }}</p>
        <a href="{{ $url }}" class="post-more">{{ __('blog.read_more') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></a>
    </div>
</article>
