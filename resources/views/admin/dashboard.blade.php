@extends('admin.layouts.app')

@section('title', __('admin.dashboard'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('admin.dashboard') }}</li>
@endsection

@php
    $statusColors = [
        'pending' => 'warning',
        'confirmed' => 'secondary',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'returned' => 'dark',
    ];
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
    $filter = '<div class="filter">
        <a class="icon" href="#" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></a>
        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
            <li class="dropdown-header text-start"><h6>'.e(__('admin.filter')).'</h6></li>
            <li><a class="dropdown-item" href="#">'.e(__('admin.today')).'</a></li>
            <li><a class="dropdown-item" href="#">'.e(__('admin.this_month')).'</a></li>
            <li><a class="dropdown-item" href="#">'.e(__('admin.this_year')).'</a></li>
        </ul>
    </div>';
    // نسبة التغيير: أخضر لو زيادة، أحمر لو انخفاض
    $change = function (?int $pct, string $vs) {
        if ($pct === null) {
            return '<span class="text-muted small pt-2">'.e(__('admin.no_comparison')).'</span>';
        }
        $up = $pct >= 0;
        return '<span class="text-'.($up ? 'success' : 'danger').' small pt-1 fw-bold">'.abs($pct).'%</span> '
            .'<span class="text-muted small pt-2 ps-1">'.e(__($up ? 'admin.increase' : 'admin.decrease')).' '.e(__('admin.vs_'.$vs)).'</span>';
    };
@endphp

@section('content')
<div class="dashboard">
@if ($isBranchScoped)
    <div class="alert alert-info d-flex align-items-center gap-2 py-2">
        <i class="bi bi-shop"></i>
        {{ $scopeBranch ? __('admin.dashboard_branch_scope', ['branch' => $scopeBranch->name]) : __('admin.dashboard_no_branch') }}
    </div>
@endif
<div class="row">

    {{-- ===== Left column ===== --}}
    <div class="col-lg-8">
        <div class="row">

            {{-- Orders today --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card info-card sales-card">
                    {!! $filter !!}
                    <div class="card-body">
                        <h5 class="card-title">{{ __('admin.orders') }} <span>| {{ __('admin.today') }}</span></h5>
                        <div class="d-flex align-items-center">
                            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-cart3"></i></div>
                            <div class="ps-3">
                                <h6>{{ number_format($stats['orders_today']) }}</h6>
                                {!! $change($stats['orders_change'], 'yesterday') !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Revenue --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card info-card revenue-card">
                    {!! $filter !!}
                    <div class="card-body">
                        <h5 class="card-title">{{ __('admin.revenue') }} <span>| {{ __('admin.this_month') }}</span></h5>
                        <div class="d-flex align-items-center">
                            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-cash-coin"></i></div>
                            <div class="ps-3">
                                <h6>{{ $money($stats['revenue_month']) }}</h6>
                                {!! $change($stats['revenue_change'], 'last_month') !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Customers --}}
            <div class="col-xxl-4 col-md-6">
                <div class="card info-card customers-card">
                    {!! $filter !!}
                    <div class="card-body">
                        <h5 class="card-title">{{ __('admin.customers') }} <span>| {{ $isBranchScoped ? __('admin.branch_customers') : __('admin.total_label') }}</span></h5>
                        <div class="d-flex align-items-center">
                            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-people"></i></div>
                            <div class="ps-3">
                                <h6>{{ number_format($stats['customers']) }}</h6>
                                <span class="text-muted small">{{ __('admin.new_this_month', ['count' => $stats['customers_new']]) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reports chart --}}
            <div class="col-12">
                <div class="card">
                    {!! $filter !!}
                    <div class="card-body">
                        <h5 class="card-title">{{ __('admin.reports') }} <span>| {{ __('admin.last_7_days') }}</span></h5>
                        <div id="reportsChart"></div>
                    </div>
                </div>
            </div>

            {{-- Recent orders --}}
            <div class="col-12">
                <div class="card recent-sales overflow-auto">
                    {!! $filter !!}
                    <div class="card-body">
                        <h5 class="card-title">{{ __('admin.recent_orders') }}</h5>
                        <table class="table table-borderless">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">{{ __('admin.customer') }}</th>
                                    <th scope="col">{{ __('admin.branch') }}</th>
                                    <th scope="col">{{ __('admin.total') }}</th>
                                    <th scope="col">{{ __('admin.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <th scope="row"><a href="{{ route('admin.orders.show', $order) }}"><bdi>{{ $order->number }}</bdi></a></th>
                                        <td>{{ $order->customer_name }}</td>
                                        <td>{{ $order->branch->name }}</td>
                                        <td>{{ $money($order->total) }}</td>
                                        <td><span class="badge bg-{{ $statusColors[$order->status] ?? 'secondary' }}">{{ __('admin.status_'.$order->status) }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">{{ __('admin.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Top selling --}}
            <div class="col-12">
                <div class="card top-selling overflow-auto">
                    {!! $filter !!}
                    <div class="card-body pb-0">
                        <h5 class="card-title">{{ __('admin.top_selling') }} <span>| {{ __('admin.this_month') }}</span></h5>
                        <table class="table table-borderless">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('admin.preview') }}</th>
                                    <th scope="col">{{ __('admin.product') }}</th>
                                    <th scope="col">{{ __('admin.price') }}</th>
                                    <th scope="col">{{ __('admin.sold') }}</th>
                                    <th scope="col">{{ __('admin.revenue') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topProducts as $row)
                                    @php $category = $row->product->category; @endphp
                                    <tr>
                                        <td><span class="product-thumb"><i class="bi {{ $category->icon ?? $category->parent?->icon ?? 'bi-capsule' }}"></i></span></td>
                                        <td><a href="{{ auth()->user()->isAdmin() ? route('admin.products.edit', $row->product_id) : route('admin.products.index', ['q' => $row->product->sku]) }}" class="text-primary fw-bold">{{ $row->product->name }}</a></td>
                                        <td>{{ $money($row->product->final_price) }}</td>
                                        <td class="fw-bold">{{ number_format($row->sold) }}</td>
                                        <td>{{ $money($row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">{{ __('admin.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- ===== Right column ===== --}}
    <div class="col-lg-4">

        {{-- Low stock --}}
        <div class="card info-card stock-card">
            <div class="card-body">
                <h5 class="card-title">{{ __('admin.low_stock') }} <span>| {{ $isBranchScoped ? ($scopeBranch?->name ?? '—') : __('admin.all_branches') }}</span></h5>
                <div class="d-flex align-items-center mb-3">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-exclamation-triangle"></i></div>
                    <div class="ps-3">
                        <h6>{{ $lowStockCount }}</h6>
                        <span class="text-muted small">{{ __('admin.products_need_restock') }}</span>
                    </div>
                </div>
                <div class="stock-list">
                    @foreach ($lowStock as $item)
                        <div class="stock-item">
                            <div>
                                <h6>{{ $item->product->name }}</h6>
                                <small>{{ $item->branch->name }}</small>
                            </div>
                            <span class="badge bg-danger-subtle text-danger">{{ __('admin.qty_left', ['qty' => $item->quantity]) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Recent activity --}}
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">{{ __('admin.recent_activity') }}</h5>
                <div class="activity">
                    @foreach ($activity as $a)
                        <div class="activity-item d-flex">
                            <div class="activite-label">{{ $a['time'] }}</div>
                            <i class="bi bi-circle-fill activity-badge text-{{ $a['color'] }} align-self-start"></i>
                            <div class="activity-content">
                                {{ __('admin.'.$a['key']) }} <a href="#" class="fw-bold text-dark"><bdi>{{ $a['ref'] }}</bdi></a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Sales by category --}}
        <div class="card">
            {!! $filter !!}
            <div class="card-body pb-0">
                <h5 class="card-title">{{ __('admin.sales_by_category') }} <span>| {{ __('admin.this_month') }}</span></h5>
                <div id="categoryChart" style="min-height: 360px;" class="pb-4"></div>
            </div>
        </div>

    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
    const chart = @json($chart);
    const isRtl = document.documentElement.dir === "rtl";

    new ApexCharts(document.querySelector("#reportsChart"), {
        series: [
            { name: @json(__('admin.orders')), data: chart.orders },
            { name: @json(__('admin.revenue_k')), data: chart.revenue },
            { name: @json(__('admin.new_customers')), data: chart.customers },
        ],
        chart: { height: 350, type: "area", toolbar: { show: false } },
        markers: { size: 4 },
        colors: ["#2b3990", "#ff0000", "#8f98c8"],
        fill: { type: "gradient", gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.4, stops: [0, 90, 100] } },
        dataLabels: { enabled: false },
        stroke: { curve: "smooth", width: 2 },
        xaxis: { categories: chart.labels },
        yaxis: { opposite: isRtl },
        legend: { position: "top", horizontalAlign: isRtl ? "right" : "left" },
    }).render();

    const cats = @json($salesByCategory);
    const currency = @json(__('admin.currency'));

    new ApexCharts(document.querySelector("#categoryChart"), {
        series: cats.map(c => c.value),
        labels: cats.map(c => c.name),
        chart: { type: "donut", height: 360 },
        colors: ["#2b3990", "#ff0000", "#8f98c8", "#ffb3b3", "#1b2464", "#ff6b6b"],
        legend: { position: "bottom" },
        dataLabels: { formatter: (v) => Math.round(v) + "%" },
        tooltip: { y: { formatter: (v) => v.toLocaleString() + " " + currency } },
        noData: { text: @json(__('admin.no_data')) },
    }).render();
});
</script>
@endpush
