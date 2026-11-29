@extends('admin.layouts.app')

@section('title', __('guide.admin_title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('guide.admin_title') }}</li>
@endsection

@section('actions')
    <a href="{{ route('store.guide') }}" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right"></i> {{ __('blog.view_on_site') }}</a>
    <a href="{{ route('admin.concerns.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('guide.new') }}</a>
@endsection

@section('content')
<p class="text-muted">{{ __('guide.admin_hint') }}</p>
<div class="card">
    <div class="card-body pt-3">
        @if ($concerns->isEmpty())
            <div class="text-center text-muted py-5"><i class="bi bi-signpost-split fs-1 d-block mb-2"></i>{{ __('guide.none') }}</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('guide.fields.name_ar') }}</th>
                            <th class="text-center">{{ __('guide.products') }}</th>
                            <th class="text-center">{{ __('guide.fields.sort_order') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($concerns as $c)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="product-thumb"><i class="bi {{ $c->icon }}"></i></span>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.concerns.edit', $c) }}" class="fw-semibold text-navy">{{ $c->name_ar }}</a>
                                            @if ($c->name_en)<div class="small text-muted" dir="ltr">{{ $c->name_en }}</div>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">{{ $c->products_count }}</td>
                                <td class="text-center">{{ $c->sort_order }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.concerns.toggle', $c) }}">
                                        @csrf @method('PATCH')
                                        <button class="badge border-0 bg-{{ $c->is_active ? 'success' : 'secondary' }}">{{ $c->is_active ? __('guide.active') : __('guide.hidden') }}</button>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($c->is_active)
                                        <a href="{{ route('store.guide.show', $c->slug) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('blog.view_on_site') }}"><i class="bi bi-box-arrow-up-right"></i></a>
                                    @endif
                                    <a href="{{ route('admin.concerns.edit', $c) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
