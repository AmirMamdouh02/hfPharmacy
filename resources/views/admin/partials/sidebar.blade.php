@php
    // route: اسم الروت (أو null لو الصفحة لسه ما اتعملتش)
    // active: نمط الروتس اللي تخلي العنصر متعلّم
    $menu = [
        ['heading' => 'main'],
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'bi-grid', 'label' => 'dashboard'],

        ['heading' => 'store'],
        ['icon' => 'bi-box-seam', 'label' => 'catalog', 'id' => 'catalog-nav', 'children' => [
            ['route' => 'admin.products.index', 'active' => 'admin.products.*', 'label' => 'products', 'perm' => 'products'],
            ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => 'categories', 'admin' => true],
            ['route' => 'admin.brands.index', 'active' => 'admin.brands.*', 'label' => 'brands', 'admin' => true],
        ]],
        ['route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'icon' => 'bi-cart3', 'label' => 'orders', 'perm' => 'orders'],
        ['route' => 'admin.prescriptions.index', 'active' => 'admin.prescriptions.*', 'icon' => 'bi-file-earmark-medical', 'label' => 'prescriptions', 'perm' => 'prescriptions'],
        ['route' => 'admin.consultations.index', 'active' => 'admin.consultations.*', 'icon' => 'bi-chat-heart', 'label' => 'consultations', 'perm' => 'consultations'],
        ['route' => 'admin.transfers.index', 'active' => 'admin.transfers.*', 'icon' => 'bi-arrow-left-right', 'label' => 'transfers', 'perm' => 'transfers'],
        ['route' => 'admin.coupons.index', 'active' => 'admin.coupons.*', 'icon' => 'bi-ticket-perforated', 'label' => 'coupons', 'admin' => true],
        ['route' => 'admin.posts.index', 'active' => 'admin.posts.*', 'icon' => 'bi-journal-richtext', 'label' => 'blog', 'admin' => true],
        ['route' => 'admin.concerns.index', 'active' => 'admin.concerns.*', 'icon' => 'bi-signpost-split', 'label' => 'guide', 'admin' => true],

        ['heading' => 'management'],
        ['route' => 'admin.customers.index', 'active' => 'admin.customers.*', 'icon' => 'bi-people', 'label' => 'customers', 'admin' => true],
        ['route' => 'admin.branches.index', 'active' => 'admin.branches.*', 'icon' => 'bi-shop', 'label' => 'branches', 'admin' => true],
        ['route' => 'admin.doctors.index', 'active' => 'admin.doctors.*|admin.visits.*', 'icon' => 'bi-heart-pulse', 'label' => 'doctors', 'admin' => true],
        ['route' => 'admin.staff.index', 'active' => 'admin.staff.*', 'icon' => 'bi-person-badge', 'label' => 'staff', 'perm' => 'staff'],
        ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'icon' => 'bi-bar-chart-line', 'label' => 'reports', 'perm' => 'reports'],
        ['route' => 'admin.settings.edit', 'active' => 'admin.settings.*', 'icon' => 'bi-gear', 'label' => 'settings', 'admin' => true],
    ];

    // إخفاء العناصر الخاصة بالأدمن، واللي الموظف ملوش صلاحية عليها
    $me = auth()->user();
    $canSee = fn (array $item) => (empty($item['admin']) || $me->isAdmin()) && (empty($item['perm']) || $me->hasPermission($item['perm']));
    $menu = collect($menu)->filter($canSee)->map(function ($item) use ($canSee) {
        if (! empty($item['children'])) {
            $item['children'] = array_values(array_filter($item['children'], $canSee));
        }
        return $item;
    })->filter(fn ($item) => ! array_key_exists('children', $item) || $item['children'])->values();
    // عنوان من غير عناصر تحته يتشال
    $menu = $menu->filter(fn ($item, $i) => ! isset($item['heading']) || (isset($menu[$i + 1]) && ! isset($menu[$i + 1]['heading'])))->all();

    $isActive = fn (array $item) => isset($item['active']) && request()->routeIs(...explode('|', $item['active']));
    $href = fn (array $item) => isset($item['route']) ? route($item['route']) : '#';
@endphp

<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        @foreach ($menu as $item)
            @if (isset($item['heading']))
                <li class="nav-heading">{{ __('admin.nav_'.$item['heading']) }}</li>
            @elseif (! empty($item['children']))
                @php $open = collect($item['children'])->contains(fn ($c) => $isActive($c)); @endphp
                <li class="nav-item">
                    <a class="nav-link {{ $open ? '' : 'collapsed' }}" data-bs-target="#{{ $item['id'] }}" data-bs-toggle="collapse" href="#">
                        <i class="bi {{ $item['icon'] }}"></i><span>{{ __('admin.'.$item['label']) }}</span><i class="bi bi-chevron-down chevron"></i>
                    </a>
                    <ul id="{{ $item['id'] }}" class="nav-content collapse {{ $open ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                        @foreach ($item['children'] as $child)
                            <li>
                                <a href="{{ $href($child) }}" class="{{ $isActive($child) ? 'active' : '' }} {{ isset($child['route']) ? '' : 'disabled-link' }}">
                                    <i class="bi bi-circle"></i><span>{{ __('admin.'.$child['label']) }}</span>
                                    @unless (isset($child['route']))<small class="soon">{{ __('admin.soon') }}</small>@endunless
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @else
                <li class="nav-item">
                    <a class="nav-link {{ $isActive($item) ? '' : 'collapsed' }} {{ isset($item['route']) ? '' : 'disabled-link' }}" href="{{ $href($item) }}">
                        <i class="bi {{ $item['icon'] }}"></i><span>{{ __('admin.'.$item['label']) }}</span>
                        @unless (isset($item['route']))<small class="soon">{{ __('admin.soon') }}</small>@endunless
                    </a>
                </li>
            @endif
        @endforeach
    </ul>

    <a href="{{ route('store.home') }}" target="_blank" rel="noopener" class="sidebar-store">
        <span class="ss-icon"><i class="bi bi-shop-window"></i></span>
        <span><strong>{{ __('admin.visit_store') }}</strong><small>{{ __('admin.visit_store_hint') }}</small></span>
        <i class="bi bi-box-arrow-up-right ms-auto"></i>
    </a>
</aside>
