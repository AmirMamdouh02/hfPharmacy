@extends('store.layouts.app')

@php
    $title = $category?->name ?? $brand?->name ?? ($term !== '' ? __('store.search_results_for', ['q' => $term]) : (($filters['offers'] ?? null) ? __('store.offers') : __('store.all_products')));
    $base = $category ? route('store.category', $category->slug) : ($brand ? route('store.brand', $brand->slug) : route('store.shop'));
    $keep = fn (array $extra = []) => array_filter(array_merge(request()->except('page'), $extra), fn ($v) => $v !== null && $v !== '');
@endphp

@php
    $storeName = (\App\Models\Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand'));
    $sep = app()->getLocale() === 'ar' ? '، ' : ', ';
    // محتوى سيو مكتوب للقسم (lang/*/category_seo.php)، وبلوك المحتوى بيظهر في أول صفحة من غير فلاتر بس
    $catSeo = $category && \Illuminate\Support\Facades\Lang::has('category_seo.'.$category->slug) ? __('category_seo.'.$category->slug) : null;
    $showSeoBlock = $catSeo && $products->currentPage() === 1 && request()->except(['page', 'lang']) === [];
    $seoDesc = match (true) {
        (bool) $catSeo => $catSeo['meta'],
        (bool) $brand => __('store.brand_meta', ['brand' => $brand->name, 'store' => $storeName]),
        default => __('store.shop_meta', ['what' => $category ? $category->name.($category->children->isNotEmpty() ? ' ('.$category->children->pluck('name')->take(4)->implode($sep).')' : '') : $title, 'name' => $storeName]),
    };
    $titleTag = match (true) {
        (bool) $catSeo => $catSeo['title'],
        (bool) $brand => __('store.brand_title', ['brand' => $brand->name]),
        ! $category && $term === '' && ! ($filters['offers'] ?? null) => __('store.all_products_title'),
        default => $title,
    };
    // رقم الصفحة في العنوان علشان ما يبقاش فيه عناوين متكررة
    $pageTitle = $titleTag.($products->currentPage() > 1 ? ' - '.__('store.page_n', ['n' => $products->currentPage()]) : '');
    $seoPosts = $showSeoBlock && ! empty($catSeo['posts'])
        ? \App\Models\Post::published()->whereIn('slug', $catSeo['posts'])->get()->sortBy(fn ($p) => array_search($p->slug, $catSeo['posts'], true))
        : collect();
    $crumbs = [['name' => __('admin.home'), 'item' => route('store.home')]];
    if ($category?->parent) $crumbs[] = ['name' => $category->parent->name, 'item' => route('store.category', $category->parent->slug)];
    if ($category || $brand) $crumbs[] = ['name' => $title, 'item' => $base];
@endphp

@section('title', $pageTitle)
@section('description', $seoDesc)
@if ($products->isNotEmpty())
    @section('og_image', $products->first()->image_url ?? '')
@endif

@if ($showSeoBlock && ! empty($catSeo['faq']))
    @push('jsonld')
        {{ \App\Support\Seo::jsonLd([
            '@type' => 'FAQPage',
            'mainEntity' => collect($catSeo['faq'])->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all(),
        ]) }}
    @endpush
@endif

@if (count($crumbs) > 1)
    @push('jsonld')
        {{ \App\Support\Seo::jsonLd([
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => \App\Support\Seo::localized($c['item'])])->all(),
        ]) }}
    @endpush
@endif

@section('content')
<div class="container py-4">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
            @if ($category?->parent)
                <li class="breadcrumb-item"><a href="{{ route('store.category', $category->parent->slug) }}">{{ $category->parent->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $title }}</li>
        </ol>
    </nav>

    @php
        $heroIcon = $category ? ($category->icon ?: ($category->parent->icon ?? 'bi-grid')) : ($brand ? 'bi-award' : ($term !== '' ? 'bi-search' : (($filters['offers'] ?? null) ? 'bi-tag' : 'bi-grid')));
        // الفلاتر المفعّلة كـ chips تقدر تشيلها واحدة واحدة
        $active = [];
        foreach ((array) ($filters['brand'] ?? []) as $bid) {
            if ($b = $brands->firstWhere('id', (int) $bid)) {
                $active[] = [$b->name, $keep(['brand' => array_values(array_diff((array) $filters['brand'], [$bid]))])];
            }
        }
        if (($filters['min'] ?? '') !== '' || ($filters['max'] ?? '') !== '') {
            $active[] = [__('store.price').': '.($filters['min'] ?? '0').' - '.($filters['max'] ?? '∞'), $keep(['min' => null, 'max' => null])];
        }
        if ($filters['in_stock'] ?? false) $active[] = [__('store.in_stock_only'), $keep(['in_stock' => null])];
        if ($filters['offers'] ?? false) $active[] = [__('store.offers_only'), $keep(['offers' => null])];
        if (($filters['rx'] ?? '') === '0') $active[] = [__('store.no_rx_only'), $keep(['rx' => null])];
    @endphp
    <div class="shop-hero">
        <span class="sh-icon"><i class="bi {{ $heroIcon }}"></i></span>
        <div class="min-w-0">
            <h1 class="page-title">{{ $title }}</h1>
            <div class="text-muted small">{{ __('store.n_products', ['count' => $products->total()]) }}</div>
            @if ($catSeo)<p class="shop-intro">{{ $catSeo['intro'] }}</p>@endif
        </div>
    </div>

    {{-- Sub-categories chips --}}
    @if ($category && $category->children->isNotEmpty())
        <div class="chip-row mb-3">
            @foreach ($category->children as $child)
                <a href="{{ route('store.category', $child->slug) }}" class="chip"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} small"></i>{{ $child->name }}</a>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        {{-- Filters --}}
        <div class="col-lg-3">
            <div class="offcanvas-lg {{ app()->getLocale() === 'ar' ? 'offcanvas-end' : 'offcanvas-start' }}" tabindex="-1" id="filters">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title">{{ __('store.filters') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filters"></button>
                </div>
                <div class="offcanvas-body d-block">
                    <form method="GET" action="{{ $base }}" class="filter-box">
                        @if ($term !== '')<input type="hidden" name="q" value="{{ $term }}">@endif
                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

                        @unless ($category || $brand)
                            <div class="filter-group">
                                <h6>{{ __('store.categories') }}</h6>
                                @foreach ($categories as $cat)
                                    <a href="{{ route('store.category', array_merge([$cat->slug], $keep())) }}" class="filter-link">{{ $cat->name }}</a>
                                @endforeach
                            </div>
                        @endunless

                        @if ($brands->isNotEmpty())
                            <div class="filter-group">
                                <h6>{{ __('store.brands') }}</h6>
                                <div class="filter-scroll">
                                    @foreach ($brands as $b)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="brand[]" value="{{ $b->id }}" id="brand-{{ $b->id }}" @checked(in_array($b->id, (array) ($filters['brand'] ?? [])))>
                                            <label class="form-check-label" for="brand-{{ $b->id }}">{{ $b->name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                                <a href="{{ route('store.brands') }}" class="filter-link small mt-1 d-inline-block">{{ __('store.all_brands') }}</a>
                            </div>
                        @endif

                        <div class="filter-group">
                            <h6>{{ __('store.price') }}</h6>
                            <div class="d-flex gap-2">
                                <input type="number" name="min" min="0" class="form-control form-control-sm" placeholder="{{ __('orders.from') }}" value="{{ $filters['min'] ?? '' }}" dir="ltr">
                                <input type="number" name="max" min="0" class="form-control form-control-sm" placeholder="{{ __('orders.to') }}" value="{{ $filters['max'] ?? '' }}" dir="ltr">
                            </div>
                        </div>

                        <div class="filter-group">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="f-stock" @checked($filters['in_stock'] ?? false)>
                                <label class="form-check-label" for="f-stock">{{ __('store.in_stock_only') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="offers" value="1" id="f-offers" @checked($filters['offers'] ?? false)>
                                <label class="form-check-label" for="f-offers">{{ __('store.offers_only') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="rx" value="0" id="f-rx" @checked(($filters['rx'] ?? '') === '0')>
                                <label class="form-check-label" for="f-rx">{{ __('store.no_rx_only') }}</label>
                            </div>
                        </div>

                        <button class="btn btn-primary w-100">{{ __('store.apply_filters') }}</button>
                        @if (array_intersect_key(request()->query(), array_flip(['brand', 'min', 'max', 'in_stock', 'offers', 'rx'])))
                            <a href="{{ $base }}{{ $term !== '' ? '?q='.urlencode($term) : '' }}" class="btn btn-link w-100 btn-sm">{{ __('products.clear') }}</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        {{-- Products --}}
        <div class="col-lg-9">
            <div class="shop-toolbar">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters"><i class="bi bi-funnel"></i> {{ __('store.filters') }}@if ($active) <span class="badge bg-primary">{{ count($active) }}</span>@endif</button>
                    @foreach ($active as [$label, $query])
                        <a href="{{ $base }}{{ $query ? '?'.http_build_query($query) : '' }}" class="chip chip-x small">{{ $label }} <i class="bi bi-x"></i></a>
                    @endforeach
                    @if (count($active) > 1)
                        <a href="{{ $base }}{{ $term !== '' ? '?q='.urlencode($term) : '' }}" class="small fw-bold text-danger">{{ __('store.clear_all') }}</a>
                    @endif
                </div>
                <form method="GET" action="{{ $base }}" class="d-flex align-items-center gap-2">
                    @foreach ($keep(['sort' => null]) as $k => $v)
                        @foreach ((array) $v as $vv)<input type="hidden" name="{{ $k }}{{ is_array($v) ? '[]' : '' }}" value="{{ $vv }}">@endforeach
                    @endforeach
                    <label class="small text-muted text-nowrap" for="sort"><i class="bi bi-sort-down"></i> {{ __('customers.sort') }}</label>
                    <select name="sort" id="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach (\App\Http\Controllers\Store\ShopController::SORTS as $s)
                            <option value="{{ $s }}" @selected($filters['sort'] === $s)>{{ __('store.sort_'.$s) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            @if ($products->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-search"></i>
                    <h5>{{ __('store.no_products') }}</h5>
                    <p class="text-muted">{{ $term !== '' ? __('store.no_products_search') : __('store.no_products_filters') }}</p>
                    <a href="{{ route('store.shop') }}" class="btn btn-primary">{{ __('store.all_products') }}</a>
                </div>
            @else
                <div class="product-grid product-grid-3">
                    @foreach ($products as $product)
                        @include('store.partials.product-card')
                    @endforeach
                </div>
                <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
            @endif
        </div>
    </div>

    @if ($showSeoBlock)
        <section class="cat-seo">
            <h2>{{ $catSeo['heading'] }}</h2>
            <p>{{ $catSeo['body'] }}</p>
            @if ($seoPosts->isNotEmpty())
                <div class="cat-seo-posts">
                    <span><i class="bi bi-journal-text"></i> {{ __('store.read_more_blog') }}</span>
                    @foreach ($seoPosts as $post)
                        <a href="{{ route('store.blog.show', $post->slug) }}">{{ $post->title }}</a>
                    @endforeach
                </div>
            @endif
            @if (! empty($catSeo['faq']))
                <h2 class="mt-4">{{ __('store.cat_faq', ['name' => $category->name]) }}</h2>
                <div class="cat-seo-faq">
                    @foreach ($catSeo['faq'] as $f)
                        <details @if ($loop->first) open @endif>
                            <summary><h3>{{ $f['q'] }}</h3></summary>
                            <p>{{ $f['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
