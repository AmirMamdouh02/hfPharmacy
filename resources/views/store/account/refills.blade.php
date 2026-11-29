@extends('store.layouts.app')

@section('title', __('refill.my_refills'))

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h1 class="page-title"><span class="pt-icon"><i class="bi bi-calendar2-heart"></i></span>{{ __('refill.my_refills') }}</h1>
                @if ($reminders->where('is_active', true)->isNotEmpty())
                    <a href="{{ route('store.account.refills.reorder') }}" class="btn btn-accent btn-shine"><i class="bi bi-bag-plus"></i> {{ __('refill.order_all') }}</a>
                @endif
            </div>
            <p class="text-muted mb-4">{{ __('refill.intro') }}</p>

            @if ($reminders->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-calendar2-heart"></i></span>
                    <h5>{{ __('refill.empty') }}</h5>
                    <p class="text-muted">{{ __('refill.empty_text') }}</p>
                    <a href="{{ route('store.account') }}" class="btn btn-primary">{{ __('account.my_orders') }}</a>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($reminders as $r)
                        @php
                            $p = $r->product;
                            $left = $r->daysLeft();
                            $tone = ! $r->is_active ? 'secondary' : ($left <= 2 ? 'danger' : ($left <= 7 ? 'warning' : 'success'));
                        @endphp
                        <div class="refill-card {{ $r->is_active ? '' : 'paused' }}">
                            <div class="d-flex gap-3 align-items-center">
                                <span class="cart-thumb">
                                    @if ($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<i class="bi {{ $p->category->icon ?? $p->category->parent?->icon ?? 'bi-capsule' }}"></i>@endif
                                </span>
                                <div class="flex-grow-1 min-w-0">
                                    <a href="{{ route('store.product', $p->slug) }}" class="fw-bold text-navy d-block text-truncate">{{ $p->name }}</a>
                                    <div class="small text-muted">{{ __('refill.qty_every', ['qty' => $r->quantity, 'every' => __('refill.interval_'.$r->interval_days)]) }}</div>
                                </div>
                                <div class="text-end">
                                    <span class="badge rounded-pill bg-{{ $tone }}">
                                        @if (! $r->is_active) {{ __('refill.paused_badge') }}
                                        @elseif ($left < 0) {{ __('refill.overdue') }}
                                        @elseif ($left === 0) {{ __('refill.today') }}
                                        @else {{ trans_choice('refill.in_days', $left, ['count' => $left]) }}
                                        @endif
                                    </span>
                                    <div class="small text-muted mt-1">{{ $r->next_date->translatedFormat('d M Y') }}</div>
                                </div>
                            </div>

                            <details class="mt-2">
                                <summary class="small fw-bold text-primary"><i class="bi bi-pencil"></i> {{ __('refill.edit') }}</summary>
                                <form method="POST" action="{{ route('store.account.refills.update', $r) }}" class="row g-2 mt-1">
                                    @csrf @method('PUT')
                                    <div class="col-3"><input type="number" name="quantity" min="1" max="99" dir="ltr" class="form-control form-control-sm" value="{{ $r->quantity }}" aria-label="{{ __('orders.qty') }}"></div>
                                    <div class="col-5">
                                        <select name="interval_days" class="form-select form-select-sm" aria-label="{{ __('refill.every') }}">
                                            @foreach (\App\Models\RefillReminder::INTERVALS as $d)
                                                <option value="{{ $d }}" @selected($r->interval_days === $d)>{{ __('refill.interval_'.$d) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-4"><input type="date" name="next_date" dir="ltr" class="form-control form-control-sm" value="{{ $r->next_date->format('Y-m-d') }}" min="{{ today()->format('Y-m-d') }}" aria-label="{{ __('refill.next_date') }}"></div>
                                    <div class="col-12"><button class="btn btn-sm btn-primary">{{ __('products.save_changes') }}</button></div>
                                </form>
                            </details>

                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <a href="{{ route('store.account.refills.reorder', ['ids' => $r->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-bag-plus"></i> {{ __('refill.order_now') }}</a>
                                <form method="POST" action="{{ route('store.account.refills.toggle', $r) }}">@csrf @method('PATCH')
                                    <button class="btn btn-sm btn-soft"><i class="bi bi-{{ $r->is_active ? 'pause' : 'play' }}"></i> {{ $r->is_active ? __('refill.pause') : __('refill.resume') }}</button>
                                </form>
                                <form method="POST" action="{{ route('store.account.refills.destroy', $r) }}" onsubmit="return confirm(@js(__('refill.confirm_delete')))">@csrf @method('DELETE')
                                    <button class="btn-remove" aria-label="{{ __('store.remove') }}"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
