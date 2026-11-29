@extends('admin.layouts.app')

@section('title', $post->exists ? __('blog.edit_post') : __('blog.new_post'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.posts.index') }}">{{ __('blog.posts') }}</a></li>
    <li class="breadcrumb-item active">{{ $post->exists ? __('blog.edit_post') : __('blog.new_post') }}</li>
@endsection

@section('actions')
    @if ($post->exists && $post->isLive())
        <a href="{{ route('store.blog.show', $post->slug) }}" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right"></i> {{ __('blog.view_on_site') }}</a>
    @endif
@endsection

@php
    $err = fn ($f) => $errors->has($f) ? 'is-invalid' : '';
    $f = fn ($k, $d = null) => old($k, $post->getAttribute($k) ?? $d);
    $publishedAt = old('published_at', $post->published_at?->format('Y-m-d\TH:i'));
@endphp

@section('content')
<form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($post->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <ul class="nav nav-pills mt-3 mb-3" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#lang-ar" type="button">العربي</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#lang-en" type="button">English</button></li>
                    </ul>
                    <div class="tab-content">
                        @foreach (['ar' => 'rtl', 'en' => 'ltr'] as $l => $dir)
                            <div class="tab-pane fade {{ $l === 'ar' ? 'show active' : '' }}" id="lang-{{ $l }}">
                                <div class="mb-3">
                                    <label class="form-label" for="title_{{ $l }}">{{ __('blog.fields.title_'.$l) }} @if ($l === 'ar')<span class="text-danger">*</span>@endif</label>
                                    <input type="text" id="title_{{ $l }}" name="title_{{ $l }}" dir="{{ $dir }}" class="form-control form-control-lg {{ $err('title_'.$l) }}" value="{{ $f('title_'.$l) }}" maxlength="200">
                                    @error('title_'.$l)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="excerpt_{{ $l }}">{{ __('blog.fields.excerpt_'.$l) }}</label>
                                    <textarea id="excerpt_{{ $l }}" name="excerpt_{{ $l }}" dir="{{ $dir }}" rows="2" maxlength="300" class="form-control {{ $err('excerpt_'.$l) }}">{{ $f('excerpt_'.$l) }}</textarea>
                                    @error('excerpt_'.$l)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-1">
                                    <label class="form-label" for="body_{{ $l }}">{{ __('blog.fields.body_'.$l) }} @if ($l === 'ar')<span class="text-danger">*</span>@endif</label>
                                    <textarea id="body_{{ $l }}" name="body_{{ $l }}" dir="{{ $dir }}" rows="18" class="form-control font-monospace {{ $err('body_'.$l) }}" style="font-size: 14px">{{ $f('body_'.$l) }}</textarea>
                                    @error('body_'.$l)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-text mb-3"><i class="bi bi-markdown"></i> {{ __('blog.body_hint') }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-send me-1 text-primary"></i> {{ __('blog.publish') }}</h5>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_published" value="1" id="is_published" @checked($f('is_published'))>
                        <label class="form-check-label" for="is_published">{{ __('blog.fields.is_published') }}</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="published_at">{{ __('blog.publish_at') }}</label>
                        <input type="datetime-local" id="published_at" name="published_at" dir="ltr" class="form-control {{ $err('published_at') }}" value="{{ $publishedAt }}">
                        <div class="form-text">{{ __('blog.publish_at_hint') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="category">{{ __('blog.fields.category') }}</label>
                        <select id="category" name="category" class="form-select">
                            @foreach (\App\Models\Post::CATEGORIES as $key => $icon)
                                <option value="{{ $key }}" @selected($f('category') === $key)>{{ __('blog.categories.'.$key) }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($post->exists)
                        <div class="mb-3">
                            <label class="form-label" for="slug">{{ __('blog.fields.slug') }}</label>
                            <input type="text" id="slug" name="slug" dir="ltr" class="form-control {{ $err('slug') }}" value="{{ old('slug', $post->slug) }}">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif
                    <button class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> {{ __('products.save_changes') }}</button>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-image me-1 text-primary"></i> {{ __('blog.cover') }}</h5>
                    <label class="image-drop mb-2" for="cover">
                        @if ($post->coverUrl())
                            <img src="{{ $post->coverUrl() }}" alt="" id="cover-preview">
                        @else
                            <span id="cover-empty"><i class="bi bi-cloud-arrow-up fs-2 d-block"></i>{{ __('blog.cover_hint') }}</span>
                            <img src="" alt="" id="cover-preview" class="d-none">
                        @endif
                    </label>
                    <input type="file" id="cover" name="cover" accept="image/png,image/jpeg,image/webp" class="form-control {{ $err('cover') }}">
                    @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($post->cover)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="remove_cover">
                            <label class="form-check-label small text-danger" for="remove_cover">{{ __('products.remove_image') }}</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</form>

@if ($post->exists)
    <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm(@js(__('blog.confirm_delete')))" class="text-end">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> {{ __('products.delete') }}</button>
    </form>
@endif
@endsection

@push('scripts')
<script>
document.getElementById('cover')?.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const img = document.getElementById('cover-preview');
    img.src = URL.createObjectURL(file);
    img.classList.remove('d-none');
    document.getElementById('cover-empty')?.classList.add('d-none');
});
</script>
@endpush
