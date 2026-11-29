@extends('admin.layouts.app')

@section('title', __('blog.posts'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('blog.posts') }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.posts.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('blog.new_post') }}</a>
@endsection

@php
    $tab = fn (?string $s) => route('admin.posts.index', array_filter(['state' => $s, 'q' => $q]));
    $badge = fn ($p) => ! $p->is_published ? ['secondary', 'draft'] : ($p->published_at?->isFuture() ? ['info', 'scheduled'] : ['success', 'published']);
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="status-tabs">
        <a href="{{ $tab(null) }}" class="status-tab {{ $state ? '' : 'active' }}">{{ __('products.all') }} <span class="count">{{ array_sum($counts) }}</span></a>
        @foreach (['published', 'scheduled', 'draft'] as $s)
            <a href="{{ $tab($s) }}" class="status-tab {{ $state === $s ? 'active' : '' }}">{{ __('blog.status_'.$s) }} <span class="count">{{ $counts[$s] }}</span></a>
        @endforeach
    </div>
    <form method="GET" class="d-flex gap-2">
        @if ($state)<input type="hidden" name="state" value="{{ $state }}">@endif
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('blog.search') }}">
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body pt-3">
        @if ($posts->isEmpty())
            <div class="text-center text-muted py-5"><i class="bi bi-journal-text fs-1 d-block mb-2"></i>{{ __('blog.no_posts') }}</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('blog.fields.title_ar') }}</th>
                            <th>{{ __('blog.fields.category') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th>{{ __('blog.fields.published_at') }}</th>
                            <th class="text-center">{{ __('blog.views') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $p)
                            @php [$color, $label] = $badge($p); @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($p->coverUrl())
                                            <img src="{{ $p->coverUrl() }}" alt="" class="product-thumb-img">
                                        @else
                                            <span class="product-thumb"><i class="bi {{ \App\Models\Post::CATEGORIES[$p->category] ?? 'bi-journal' }}"></i></span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.posts.edit', $p) }}" class="fw-semibold text-navy">{{ $p->title_ar }}</a>
                                            @if ($p->title_en)<div class="small text-muted text-truncate" dir="ltr">{{ $p->title_en }}</div>@endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ __('blog.categories.'.$p->category) }}</span></td>
                                <td><span class="badge bg-{{ $color }}">{{ __('blog.status_'.$label) }}</span></td>
                                <td class="small text-muted text-nowrap">{{ $p->published_at?->translatedFormat('d M Y – H:i') ?? '—' }}</td>
                                <td class="text-center">{{ number_format($p->views) }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($p->isLive())
                                        <a href="{{ route('store.blog.show', $p->slug) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('blog.view_on_site') }}"><i class="bi bi-box-arrow-up-right"></i></a>
                                    @endif
                                    <a href="{{ route('admin.posts.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center">{{ $posts->links() }}</div>
        @endif
    </div>
</div>
@endsection
