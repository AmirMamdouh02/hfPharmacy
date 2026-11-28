@php
    // كل عنصر: [route أو null, أيقونة, مفتاح الترجمة, عناصر فرعية]
    $menu = [
        ['heading' => 'main'],
        ['route' => 'admin.dashboard', 'icon' => 'bi-grid', 'label' => 'dashboard'],

        ['heading' => 'store'],
        ['icon' => 'bi-box-seam', 'label' => 'catalog', 'id' => 'catalog-nav', 'children' => [
            ['label' => 'products'],
            ['label' => 'categories'],
            ['label' => 'brands'],
        ]],
        ['icon' => 'bi-cart3', 'label' => 'orders'],
        ['icon' => 'bi-file-earmark-medical', 'label' => 'prescriptions'],
        ['icon' => 'bi-ticket-perforated', 'label' => 'coupons'],

        ['heading' => 'management'],
        ['icon' => 'bi-people', 'label' => 'customers'],
        ['icon' => 'bi-shop', 'label' => 'branches'],
        ['icon' => 'bi-bar-chart-line', 'label' => 'reports'],
        ['icon' => 'bi-gear', 'label' => 'settings'],
    ];
@endphp

<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        @foreach ($menu as $item)
            @if (isset($item['heading']))
                <li class="nav-heading">{{ __('admin.nav_'.$item['heading']) }}</li>
            @elseif (! empty($item['children']))
                <li class="nav-item">
                    <a class="nav-link collapsed" data-bs-target="#{{ $item['id'] }}" data-bs-toggle="collapse" href="#">
                        <i class="bi {{ $item['icon'] }}"></i><span>{{ __('admin.'.$item['label']) }}</span><i class="bi bi-chevron-down chevron"></i>
                    </a>
                    <ul id="{{ $item['id'] }}" class="nav-content collapse" data-bs-parent="#sidebar-nav">
                        @foreach ($item['children'] as $child)
                            <li><a href="#"><i class="bi bi-circle"></i><span>{{ __('admin.'.$child['label']) }}</span></a></li>
                        @endforeach
                    </ul>
                </li>
            @else
                @php $active = isset($item['route']) && request()->routeIs($item['route']); @endphp
                <li class="nav-item">
                    <a class="nav-link {{ $active ? '' : 'collapsed' }}" href="{{ isset($item['route']) ? route($item['route']) : '#' }}">
                        <i class="bi {{ $item['icon'] }}"></i><span>{{ __('admin.'.$item['label']) }}</span>
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</aside>
