@extends('admin.layouts.app')

@section('title', __('admin.dashboard'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('admin.dashboard') }}</li>
@endsection

@php
    $statusColors = [
        'pending' => 'warning',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
    ];
    $money = fn ($v) => number_format($v).' '.__('admin.currency');
    $filter = '<div class="filter">
        <a class="icon" href="#" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></a>
        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
            <li class="dropdown-header text-start"><h6>'.e(__('admin.filter')).'</h6></li>
            <li><a class="dropdown-item" href="#">'.e(__('admin.today')).'</a></li>
            <li><a class="dropdown-item" href="#">'.e(__('admin.this_month')).'</a></li>
            <li><a class="dropdown-item" href="#">'.e(__('admin.this_year')).'</a></li>
        </ul>
    </div>';
@endphp

@section('content')
<div class="dashboard">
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
                                <span class="text-success small pt-1 fw-bold">{{ $stats['orders_change'] }}%</span>
                                <span class="text-muted small pt-2 ps-1">{{ __('admin.increase') }}</span>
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
                                <span class="text-success small pt-1 fw-bold">{{ $stats['revenue_change'] }}%</span>
                                <span class="text-muted small pt-2 ps-1">{{ __('admin.increase') }}</span>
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
                        <h5 class="card-title">{{ __('admin.customers') }} <span>| {{ __('admin.this_year') }}</span></h5>
                        <div class="d-flex align-items-center">
                            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-people"></i></div>
                            <div class="ps-3">
                                <h6>{{ number_format($stats['customers']) }}</h6>
                                <span class="text-danger small pt-1 fw-bold">{{ abs($stats['customers_change']) }}%</span>
                                <span class="text-muted small pt-2 ps-1">{{ __('admin.decrease') }}</span>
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
                        <h5 class="card-title">{{ __('admin.recent_orders') }} <span>| {{ __('admin.today') }}</span></h5>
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
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <th scope="row"><a href="#"><bdi>#{{ $order['id'] }}</bdi></a></th>
                                        <td>{{ $order['customer'] }}</td>
                                        <td>{{ __('admin.'.$order['branch']) }}</td>
                                        <td>{{ $money($order['total']) }}</td>
                                        <td><span class="badge bg-{{ $statusColors[$order['status']] }}">{{ __('admin.status_'.$order['status']) }}</span></td>
                                    </tr>
                                @endforeach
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
                                @foreach ($topProducts as $p)
                                    <tr>
                                        <td><span class="product-thumb"><i class="bi {{ $p['icon'] }}"></i></span></td>
                                        <td><a href="#" class="text-primary fw-bold">{{ $p['name'] }}</a></td>
                                        <td>{{ $money($p['price']) }}</td>
                                        <td class="fw-bold">{{ $p['sold'] }}</td>
                                        <td>{{ $money($p['price'] * $p['sold']) }}</td>
                                    </tr>
                                @endforeach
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
                <h5 class="card-title">{{ __('admin.low_stock') }} <span>| {{ __('admin.all_branches') }}</span></h5>
                <div class="d-flex align-items-center mb-3">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center"><i class="bi bi-exclamation-triangle"></i></div>
                    <div class="ps-3">
                        <h6>{{ $stats['low_stock'] }}</h6>
                        <span class="text-muted small">{{ __('admin.products_need_restock') }}</span>
                    </div>
                </div>
                <div class="stock-list">
                    @foreach ($lowStock as $item)
                        <div class="stock-item">
                            <div>
                                <h6>{{ $item['name'] }}</h6>
                                <small>{{ __('admin.'.$item['branch']) }}</small>
                            </div>
                            <span class="badge bg-danger-subtle text-danger">{{ __('admin.qty_left', ['qty' => $item['qty']]) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Recent activity --}}
        <div class="card">
            {!! $filter !!}
            <div class="card-body">
                <h5 class="card-title">{{ __('admin.recent_activity') }} <span>| {{ __('admin.today') }}</span></h5>
                <div class="activity">
                    @foreach ($activity as $a)
                        <div class="activity-item d-flex">
                            <div class="activite-label">{{ __('admin.time_'.$a['time'][0], ['n' => $a['time'][1]]) }}</div>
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
        colors: ["#4154f1", "#2eca6a", "#ff771d"],
        fill: { type: "gradient", gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.4, stops: [0, 90, 100] } },
        dataLabels: { enabled: false },
        stroke: { curve: "smooth", width: 2 },
        xaxis: { categories: chart.labels },
        yaxis: { opposite: isRtl },
        legend: { position: "top", horizontalAlign: isRtl ? "right" : "left" },
    }).render();

    const cats = @json(collect($salesByCategory)->map(fn ($c) => ['name' => __('admin.'.$c['key']), 'value' => $c['value']]));

    new ApexCharts(document.querySelector("#categoryChart"), {
        series: cats.map(c => c.value),
        labels: cats.map(c => c.name),
        chart: { type: "donut", height: 360 },
        colors: ["#4154f1", "#2eca6a", "#ff771d", "#0dcaf0", "#e2394b"],
        legend: { position: "bottom" },
        dataLabels: { formatter: (v) => Math.round(v) + "%" },
    }).render();
});
</script>
@endpush
