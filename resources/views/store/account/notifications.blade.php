@extends('store.layouts.app')

@section('title', __('notify.my_notifications'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <h1 class="page-title mb-3"><span class="pt-icon"><i class="bi bi-bell"></i></span>{{ __('notify.my_notifications') }}</h1>

            @if ($items->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-bell"></i></span>
                    <h5>{{ __('notify.none') }}</h5>
                    <p class="text-muted">{{ __('notify.none_text') }}</p>
                </div>
            @else
                <div class="cart-box">
                    @foreach ($items as $n)
                        <a href="{{ route('store.account.notifications.open', $n->id) }}" class="notif-row {{ $n->read ? '' : 'unread' }}">
                            <span class="notif-icon text-{{ $n->color }} bg-{{ $n->color }}-subtle"><i class="bi {{ $n->icon }}"></i></span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-block fw-bold text-navy">{{ $n->title }}</span>
                                <span class="d-block small text-muted">{{ $n->body }}</span>
                            </span>
                            <span class="small text-muted text-nowrap">{{ $n->time }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="mt-3">{{ $page->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
