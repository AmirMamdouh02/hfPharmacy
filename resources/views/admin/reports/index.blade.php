@extends('admin.layouts.app')

@section('title', __('reports.title'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('reports.title') }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.reports.export', array_filter($filters)) }}" class="btn btn-success"><i class="bi bi-file-earmark-spreadsheet"></i> {{ __('reports.export') }}</a>
@endsection

@php
    $money = fn ($v) => number_format((float) $v).' '.__('admin.currency');
    $change = function (?int $pct) {
        if ($pct === null) return '';
        $up = $pct >= 0;
        return '<span class="small fw-semibold text-'.($up ? 'success' : 'danger').'"><i class="bi bi-arrow-'.($up ? 'up' : 'down').'-short"></i>'.abs($pct).'%</span>';
    };
    $presetUrl = fn (string $p) => route('admin.reports.index', array_filter(['preset' => $p, 'branch_id' => $filters['branch_id']]));
    $totalRevenue = max(1, $kpis['revenue']);
    $chartData = [
        'timeline' => $timeline,
        'categories' => ['labels' => $byCategory->pluck('name'), 'values' => $byCategory->pluck('revenue')],
        'hours' => $byHour,
        'i18n' => [
            'orders' => __('admin.orders'),
            'revenue' => __('admin.revenue'),
            'currency' => __('admin.currency'),
        ],
    ];
@endphp

@section('content')
<div class="reports-page">

    {{-- Period & branch --}}
    <div class="card">
        <div class="card-body pt-3">
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach (array_diff(\App\Services\ReportService::PRESETS, ['custom']) as $p)
                    <a href="{{ $presetUrl($p) }}" class="status-tab {{ $filters['preset'] === $p ? 'active' : '' }}">{{ __('reports.preset_'.$p) }}</a>
                @endforeach
            </div>
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="preset" value="custom">
                <div class="col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('orders.from') }}</label>
                    <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control" dir="ltr">
                </div>
                <div class="col-md-3 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('orders.to') }}</label>
                    <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control" dir="ltr">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">{{ __('admin.branch') }}</label>
                    <select name="branch_id" class="form-select">
                        @if (auth()->user()->isAdmin())<option value="">{{ __('admin.all_branches') }}</option>@endif
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" @selected($filters['branch_id'] == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> {{ __('reports.apply') }}</button>
                </div>
            </form>
            <div class="small text-muted mt-2">
                <i class="bi bi-calendar3"></i>
                {{ __('reports.period', ['from' => $report->from->translatedFormat('d M Y'), 'to' => $report->to->translatedFormat('d M Y')]) }}
                — {{ __('reports.compared_to', ['from' => $report->previous()->from->translatedFormat('d M'), 'to' => $report->previous()->to->translatedFormat('d M Y')]) }}
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['revenue', 'bi-cash-coin', 'success', $money($kpis['revenue'])],
            ['orders', 'bi-cart-check', 'primary', number_format($kpis['orders'])],
            ['avg_order', 'bi-receipt', 'info', $money($kpis['avg_order'])],
            ['items', 'bi-box-seam', 'warning', number_format($kpis['items'])],
            ['buyers', 'bi-people', 'primary', number_format($kpis['buyers'])],
            ['new_customers', 'bi-person-plus', 'success', number_format($kpis['new_customers'])],
        ] as [$key, $icon, $color, $value])
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0">
                    <div class="card-body py-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="stat-icon text-{{ $color }} bg-{{ $color }}-subtle"><i class="bi {{ $icon }}"></i></span>
                            {!! $change($changes[$key] ?? null) !!}
                        </div>
                        <div class="kpi-value mt-2">{{ $value }}</div>
                        <div class="kpi-label">{{ __('reports.kpi_'.$key) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        {{-- Timeline --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.sales_over_time') }} <span>| {{ __($timeline['monthly'] ? 'reports.monthly' : 'reports.daily') }}</span></h5>
                    <div id="timelineChart"></div>
                </div>
            </div>
        </div>

        {{-- Extra figures --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.more_figures') }}</h5>
                    <div class="coupon-stats">
                        <div><span>{{ __('reports.discounts') }}</span><strong class="text-danger">{{ $money($kpis['discount']) }}</strong></div>
                        <div><span>{{ __('reports.delivery_fees') }}</span><strong>{{ $money($kpis['delivery']) }}</strong></div>
                        <div><span>{{ __('reports.cancel_rate') }}</span><strong class="{{ $kpis['cancel_rate'] > 10 ? 'text-danger' : '' }}">{{ $kpis['cancel_rate'] }}% <small class="text-muted">({{ $kpis['cancelled'] }})</small></strong></div>
                    </div>

                    <h6 class="mt-4 mb-2 text-navy fw-semibold">{{ __('orders.payment') }}</h6>
                    @foreach ($breakdowns['payment'] as $row)
                        @php $pct = round($row->r / $totalRevenue * 100); @endphp
                        <div class="small d-flex justify-content-between"><span>{{ __('orders.method_'.$row->k) }}</span><span>{{ $row->c }} · {{ $pct }}%</span></div>
                        <div class="progress mb-2" style="height:6px"><div class="progress-bar" style="width: {{ $pct }}%"></div></div>
                    @endforeach

                    <h6 class="mt-3 mb-2 text-navy fw-semibold">{{ __('orders.delivery') }}</h6>
                    @foreach ($breakdowns['delivery'] as $row)
                        @php $pct = round($row->r / $totalRevenue * 100); @endphp
                        <div class="small d-flex justify-content-between"><span>{{ __('orders.delivery_'.$row->k) }}</span><span>{{ $row->c }} · {{ $pct }}%</span></div>
                        <div class="progress mb-2" style="height:6px"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Branches --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.by_branch') }}</h5>
                    <table class="table align-middle products-table mb-0">
                        <thead><tr><th>{{ __('admin.branch') }}</th><th>{{ __('admin.orders') }}</th><th>{{ __('admin.revenue') }}</th><th>{{ __('reports.kpi_avg_order') }}</th><th style="width:25%"></th></tr></thead>
                        <tbody>
                            @foreach ($byBranch as $b)
                                @php $pct = round($b->revenue / $totalRevenue * 100); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $b->name }}</td>
                                    <td>{{ $b->orders }}</td>
                                    <td class="text-nowrap">{{ $money($b->revenue) }}</td>
                                    <td class="text-nowrap small">{{ $money($b->avg) }}</td>
                                    <td><div class="progress" style="height:6px" title="{{ $pct }}%"><div class="progress-bar" style="width: {{ $pct }}%"></div></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Categories --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('admin.sales_by_category') }}</h5>
                    <div id="categoryChart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Top products --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.top_products') }}</h5>
                    <div class="table-responsive">
                        <table class="table align-middle products-table mb-0">
                            <thead><tr><th>#</th><th>{{ __('products.product') }}</th><th>{{ __('orders.qty') }}</th><th>{{ __('admin.orders') }}</th><th>{{ __('admin.revenue') }}</th></tr></thead>
                            <tbody>
                                @forelse ($topProducts as $i => $p)
                                    <tr>
                                        <td class="text-muted">{{ $i + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold text-navy">{{ $p->product?->name ?? $p->name }}</div>
                                            @if ($p->product)<div class="small text-muted"><bdi>{{ $p->product->sku }}</bdi></div>@endif
                                        </td>
                                        <td>{{ number_format($p->qty) }}</td>
                                        <td>{{ $p->orders }}</td>
                                        <td class="fw-semibold text-nowrap">{{ $money($p->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('admin.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{-- Hours --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.by_hour') }}</h5>
                    <div id="hourChart"></div>
                    <div class="form-text">{{ __('reports.by_hour_hint') }}</div>
                </div>
            </div>

            {{-- Coupons --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.top_coupons') }}</h5>
                    @forelse ($topCoupons as $c)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                            <span class="coupon-code">{{ $c->code }}</span>
                            <span>{{ $c->c }} · <span class="text-danger">− {{ $money($c->d) }}</span></span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">{{ __('admin.no_data') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- Status --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('reports.by_status') }}</h5>
                    @foreach (\App\Models\Order::STATUSES as $s)
                        @if ($breakdowns['status'][$s] ?? 0)
                            <div class="d-flex justify-content-between small py-1">
                                <span class="badge bg-{{ \App\Models\Order::STATUS_COLORS[$s] }}">{{ __('admin.status_'.$s) }}</span>
                                <span class="fw-semibold">{{ $breakdowns['status'][$s] }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const d = @json($chartData);
    const isRtl = document.documentElement.dir === 'rtl';
    const fmt = (v) => Number(v).toLocaleString() + ' ' + d.i18n.currency;

    new ApexCharts(document.querySelector('#timelineChart'), {
        series: [
            { name: d.i18n.revenue, type: 'area', data: d.timeline.revenue },
            { name: d.i18n.orders, type: 'line', data: d.timeline.orders },
        ],
        chart: { height: 340, toolbar: { show: false } },
        colors: ['#2b3990', '#ff0000'],
        stroke: { curve: 'smooth', width: [2, 3] },
        fill: { type: ['gradient', 'solid'], gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
        dataLabels: { enabled: false },
        xaxis: { categories: d.timeline.labels, tickAmount: Math.min(d.timeline.labels.length, 12) },
        yaxis: [
            { title: { text: d.i18n.revenue }, labels: { formatter: (v) => Math.round(v).toLocaleString() }, opposite: isRtl },
            { title: { text: d.i18n.orders }, opposite: !isRtl, labels: { formatter: (v) => Math.round(v) } },
        ],
        tooltip: { shared: true, y: [{ formatter: fmt }, { formatter: (v) => v }] },
        legend: { position: 'top', horizontalAlign: isRtl ? 'right' : 'left' },
    }).render();

    new ApexCharts(document.querySelector('#categoryChart'), {
        series: [{ name: d.i18n.revenue, data: d.categories.values }],
        chart: { type: 'bar', height: 300, toolbar: { show: false } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
        colors: ['#2b3990'],
        dataLabels: { enabled: false },
        xaxis: { categories: d.categories.labels, labels: { formatter: (v) => Math.round(v).toLocaleString() } },
        yaxis: { opposite: isRtl },
        tooltip: { y: { formatter: fmt } },
    }).render();

    new ApexCharts(document.querySelector('#hourChart'), {
        series: [{ name: d.i18n.orders, data: d.hours }],
        chart: { type: 'bar', height: 200, toolbar: { show: false }, sparkline: { enabled: false } },
        plotOptions: { bar: { borderRadius: 2, columnWidth: '70%' } },
        colors: ['#ff0000'],
        dataLabels: { enabled: false },
        xaxis: { categories: [...Array(24).keys()].map(h => String(h).padStart(2, '0')), labels: { rotate: 0, hideOverlappingLabels: true }, tickAmount: 8 },
        yaxis: { show: false },
        grid: { show: false },
    }).render();
});
</script>
@endpush
