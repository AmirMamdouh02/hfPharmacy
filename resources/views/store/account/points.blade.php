@extends('store.layouts.app')

@section('title', __('loyalty.my_points'))

@php
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $L = \App\Services\Loyalty::class;
@endphp

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">@include('store.account._layout')</div>
        <div class="col-lg-9">
            <h1 class="page-title mb-3"><span class="pt-icon"><i class="bi bi-stars"></i></span>{{ __('loyalty.my_points') }}</h1>

            <div class="points-hero mb-4">
                <div>
                    <small>{{ __('loyalty.balance') }}</small>
                    <div class="ph-balance"><span data-count="{{ $balance }}">{{ $balance }}</span> <small>{{ __('loyalty.points') }}</small></div>
                    <div class="ph-value">{{ __('loyalty.worth', ['amount' => $money($value)]) }}</div>
                </div>
                <i class="bi bi-gift ph-icon"></i>
            </div>

            <div class="row g-3 mb-4">
                @foreach ([
                    ['bi-bag-check', __('loyalty.how_earn'), __('loyalty.how_earn_text', ['points' => rtrim(rtrim(number_format($L::pointsPerEgp(), 2), '0'), '.')])],
                    ['bi-stars', __('loyalty.how_use'), __('loyalty.how_use_text', ['min' => $L::minRedeem(), 'percent' => $L::maxPercent()])],
                    ['bi-calculator', __('loyalty.how_value'), __('loyalty.how_value_text', ['points' => 100, 'amount' => $money($L::valueOf(100))])],
                ] as [$icon, $t, $d])
                    <div class="col-md-4"><div class="stat-card h-100"><span class="sc-icon"><i class="bi {{ $icon }}"></i></span><span><strong class="fs-6">{{ $t }}</strong><small>{{ $d }}</small></span></div></div>
                @endforeach
            </div>

            @if ($categoryRates->isNotEmpty())
                <div class="points-cats mb-4">
                    <h2 class="h6 fw-bold text-navy mb-2"><i class="bi bi-stars text-warning"></i> {{ __('loyalty.category_rates') }}</h2>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($categoryRates as $c)
                            @php $r = rtrim(rtrim(number_format((float) $c->points_per_egp, 2), '0'), '.'); @endphp
                            <a href="{{ route('store.category', $c->slug) }}" class="pc-chip {{ (float) $c->points_per_egp > $L::pointsPerEgp() ? 'up' : 'down' }}">
                                <span>{{ $c->name }}</span>
                                <b>{{ (float) $c->points_per_egp > 0 ? __('loyalty.rate_chip', ['points' => $r]) : __('loyalty.rate_none') }}</b>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <h2 class="h5 fw-bold text-navy mb-3">{{ __('loyalty.history') }}</h2>
            @if ($transactions->isEmpty())
                <div class="empty-state empty-card">
                    <span class="empty-icon"><i class="bi bi-stars"></i></span>
                    <h5>{{ __('loyalty.no_history') }}</h5>
                    <a href="{{ route('store.shop') }}" class="btn btn-primary">{{ __('store.shop_now') }}</a>
                </div>
            @else
                <div class="cart-box">
                    @foreach ($transactions as $t)
                        @php [$icon, $color] = \App\Models\LoyaltyTransaction::TYPE_STYLE[$t->type]; @endphp
                        <div class="cart-line">
                            <span class="oc-icon bg-{{ $color }}-subtle text-{{ $color }}" style="width:42px;height:42px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center"><i class="bi {{ $icon }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-navy">{{ __('loyalty.type_'.$t->type) }}
                                    @if ($t->order)<a href="{{ route('store.account.order', $t->order) }}" class="small"><bdi>{{ $t->order->number }}</bdi></a>@endif
                                </div>
                                <div class="small text-muted">{{ $t->created_at->translatedFormat('d M Y – H:i') }}@if ($t->type === 'adjust' && $t->note) · {{ $t->note }}@endif</div>
                            </div>
                            <div class="fw-bold text-nowrap {{ $t->points > 0 ? 'text-success' : 'text-danger' }}" dir="ltr">{{ $t->points > 0 ? '+' : '' }}{{ number_format($t->points) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 d-flex justify-content-center">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
