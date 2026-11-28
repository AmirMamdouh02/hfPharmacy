<header id="header" class="header fixed-top d-flex align-items-center">

    <div class="d-flex align-items-center justify-content-between">
        @php
            $storeLogo = \App\Support\ImageField::url(\App\Models\Setting::get('store_logo'));
            $storeName = \App\Models\Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand');
        @endphp
        <a href="{{ route('admin.dashboard') }}" class="logo d-flex align-items-center">
            @if ($storeLogo)
                <img src="{{ $storeLogo }}" alt="" class="logo-img">
            @else
                <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
            @endif
            <span class="d-none d-lg-block">{{ $storeName }}</span>
        </a>
        <i class="bi bi-list toggle-sidebar-btn"></i>
    </div>

    <div class="search-bar">
        <form class="search-form d-flex align-items-center" method="GET" action="#">
            <input type="text" name="q" placeholder="{{ __('admin.search_placeholder') }}" title="{{ __('admin.search') }}">
            <button type="submit" title="{{ __('admin.search') }}"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <nav class="header-nav ms-auto">
        <ul class="d-flex align-items-center">

            <li class="nav-item d-block d-lg-none">
                <a class="nav-link nav-icon search-bar-toggle" href="#"><i class="bi bi-search"></i></a>
            </li>

            {{-- Language switch --}}
            <li class="nav-item">
                @if (app()->getLocale() === 'ar')
                    <a class="nav-link lang-switch" href="{{ route('lang.switch', 'en') }}" title="English">EN</a>
                @else
                    <a class="nav-link lang-switch" href="{{ route('lang.switch', 'ar') }}" title="العربية">ع</a>
                @endif
            </li>

            {{-- Notifications --}}
            <li class="nav-item dropdown">
                <a class="nav-link nav-icon" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-bell"></i>
                    <span class="badge bg-primary badge-number">3</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow notifications">
                    <li class="dropdown-header">{{ __('admin.notifications_count', ['count' => 3]) }}</li>
                    <li><hr class="dropdown-divider"></li>
                    <li class="notification-item">
                        <i class="bi bi-exclamation-circle text-warning"></i>
                        <div><h4>{{ __('admin.low_stock') }}</h4><p>{{ __('admin.notif_low_stock') }}</p></div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li class="notification-item">
                        <i class="bi bi-file-earmark-medical text-info"></i>
                        <div><h4>{{ __('admin.prescriptions') }}</h4><p>{{ __('admin.notif_prescription') }}</p></div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li class="notification-item">
                        <i class="bi bi-check-circle text-success"></i>
                        <div><h4>{{ __('admin.orders') }}</h4><p>{{ __('admin.notif_order') }}</p></div>
                    </li>
                </ul>
            </li>

            {{-- Profile --}}
            <li class="nav-item dropdown pe-3">
                <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
                    <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span class="d-none d-md-block dropdown-toggle ps-2">{{ auth()->user()->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile">
                    <li class="dropdown-header">
                        <h6>{{ auth()->user()->name }}</h6>
                        <span>
                            {{ __('admin.role_'.auth()->user()->role) }}
                            @if (auth()->user()->branch)
                                &middot; {{ auth()->user()->branch->name }}
                            @endif
                        </span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    @if (auth()->user()->isAdmin())
                        <li><a class="dropdown-item d-flex align-items-center" href="{{ route('admin.staff.edit', auth()->user()) }}"><i class="bi bi-person"></i><span>{{ __('admin.my_profile') }}</span></a></li>
                        <li><a class="dropdown-item d-flex align-items-center" href="{{ route('admin.settings.edit') }}"><i class="bi bi-gear"></i><span>{{ __('admin.settings') }}</span></a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item d-flex align-items-center"><i class="bi bi-box-arrow-right"></i><span>{{ __('admin.logout') }}</span></button>
                        </form>
                    </li>
                </ul>
            </li>

        </ul>
    </nav>
</header>
