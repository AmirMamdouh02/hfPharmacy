{{-- قائمة "حسابي" الجانبية — بتتضمن جوه كل صفحات الحساب --}}
@php
    $nav = [
        ['store.account', 'bi-bag-check', 'my_orders', ['store.account', 'store.account.order']],
        ['store.account.notifications', 'bi-bell', 'notifications', ['store.account.notifications']],
        ['store.account.prescriptions', 'bi-file-earmark-medical', 'my_prescriptions', ['store.account.prescriptions']],
        ['store.account.wishlist', 'bi-heart', 'store.wishlist', ['store.account.wishlist']],
        ['store.account.refills', 'bi-calendar2-heart', 'refill.my_refills', ['store.account.refills*']],
        ['store.account.points', 'bi-stars', 'loyalty.my_points', ['store.account.points']],
        ['store.account.consultations', 'bi-chat-heart', 'consultations.my_consultations', ['store.account.consultations*']],
        ['store.account.profile', 'bi-person', 'profile', ['store.account.profile']],
    ];
@endphp
<div class="account-nav">
    <div class="acc-head d-flex align-items-center gap-2">
        <span class="acc-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
        <div class="min-w-0">
            <div class="fw-bold text-truncate">{{ auth()->user()->name }}</div>
            <div class="small opacity-75"><bdi>{{ auth()->user()->phone }}</bdi></div>
        </div>
    </div>
    <nav class="nav flex-column">
        @foreach ($nav as [$route, $icon, $label, $active])
            <a class="nav-link {{ request()->routeIs(...$active) ? 'active' : '' }}" href="{{ route($route) }}"><i class="bi {{ $icon }}"></i> {{ __(str_contains($label, '.') ? $label : 'account.'.$label) }}
            </a>
        @endforeach
        <a class="nav-link" href="{{ route('store.prescriptions.upload') }}"><i class="bi bi-cloud-arrow-up"></i> {{ __('account.upload_rx') }}</a>
        <form method="POST" action="{{ route('store.logout') }}">@csrf
            <button class="nav-link text-danger border-0 bg-transparent w-100 text-start"><i class="bi bi-box-arrow-right"></i> {{ __('admin.logout') }}</button>
        </form>
    </nav>
</div>
