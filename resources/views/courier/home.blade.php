@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2b3990">
    <title>{{ __('courier.title') }} | {{ __('admin.brand') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    @if ($isRtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        :root { --p: #2b3990; --a: #ff0000; --navy: #1b2464; --line: #e9edf6; }
        body { font-family: {{ $isRtl ? '"Cairo"' : '"Nunito"' }}, sans-serif; background: #f4f6fc; color: #26324b; padding-bottom: 30px; }
        .top { background: linear-gradient(120deg, var(--navy), var(--p)); color: #fff; padding: 18px 16px 54px; border-bottom: 3px solid var(--a); }
        .top h1 { font-size: 21px; font-weight: 800; margin: 0; }
        .stats { display: flex; gap: 10px; margin: -38px 12px 14px; }
        .stat { flex: 1; background: #fff; border-radius: 16px; padding: 12px; text-align: center; box-shadow: 0 8px 22px rgba(27,36,100,.1); }
        .stat strong { display: block; font-size: 24px; color: var(--navy); }
        .stat small { color: #6b7a99; font-weight: 700; }
        .wrap { padding: 0 12px; }
        .card-o { background: #fff; border-radius: 18px; padding: 14px; margin-bottom: 12px; box-shadow: 0 4px 16px rgba(27,36,100,.07); border-inline-start: 5px solid var(--p); }
        .card-o.shipped { border-inline-start-color: #f59f00; }
        .num { font-weight: 800; color: var(--navy); }
        .addr { background: #f5f6fc; border-radius: 12px; padding: 10px 12px; margin: 10px 0; font-size: 14.5px; line-height: 1.7; }
        .collect { display: flex; justify-content: space-between; align-items: center; background: #fff3f3; color: #a30000; border-radius: 12px; padding: 10px 12px; font-weight: 800; }
        .collect.paid { background: #e6f9ee; color: #146c43; }
        .acts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin: 10px 0; }
        .acts a { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 10px 4px; border-radius: 12px; background: #eceefb; color: var(--p); font-weight: 700; font-size: 13px; text-decoration: none; }
        .acts a i { font-size: 20px; }
        .acts a.wa { background: #e6f9ee; color: #128c4a; }
        .big { width: 100%; padding: 14px; border-radius: 14px; font-weight: 800; font-size: 17px; }
        .section-t { font-weight: 800; color: var(--navy); margin: 18px 4px 10px; }
        .done { display: flex; justify-content: space-between; background: #fff; border-radius: 12px; padding: 10px 12px; margin-bottom: 6px; font-size: 14px; }
        .empty { text-align: center; padding: 40px 10px; color: #6b7a99; }
        .empty i { font-size: 48px; color: #c3c8e6; }
    </style>
</head>
<body>
<header class="top">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-scooter"></i> {{ __('courier.hello', ['name' => \Illuminate\Support\Str::words($user->name, 1, '')]) }}</h1>
            <small class="opacity-75">{{ $user->branch?->name }} · {{ now()->translatedFormat('l d M') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('lang.switch', $isRtl ? 'en' : 'ar') }}" class="btn btn-sm btn-outline-light">{{ $isRtl ? 'EN' : 'ع' }}</a>
            <form method="POST" action="{{ route('courier.logout') }}">@csrf<button class="btn btn-sm btn-light" aria-label="{{ __('admin.logout') }}"><i class="bi bi-box-arrow-right"></i></button></form>
        </div>
    </div>
</header>

<div class="stats">
    <div class="stat"><strong>{{ $active->count() }}</strong><small>{{ __('courier.to_deliver') }}</small></div>
    <div class="stat"><strong>{{ $doneToday->count() }}</strong><small>{{ __('courier.done_today') }}</small></div>
    <div class="stat"><strong dir="ltr">{{ number_format($doneToday->where('payment_method', '!=', 'online')->sum('total')) }}</strong><small>{{ __('courier.cash_today') }}</small></div>
</div>

<main class="wrap">
    @if (session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

    @forelse ($active as $o)
        @php
            $phone = preg_replace('/\D/', '', $o->customer_phone);
            $wa = str_starts_with($phone, '0') ? '2'.$phone : $phone;
            $toCollect = $o->payment_status !== 'paid' && $o->payment_method !== 'online';
        @endphp
        <article class="card-o {{ $o->status }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="num"><bdi>{{ $o->number }}</bdi></div>
                    <div class="small text-muted">{{ $o->customer_name }} · {{ trans_choice('courier.items', $o->items->sum('quantity'), ['count' => $o->items->sum('quantity')]) }}</div>
                </div>
                <span class="badge rounded-pill bg-{{ $o->status === 'shipped' ? 'warning text-dark' : 'primary' }}">{{ __('admin.status_'.$o->status) }}</span>
            </div>
            <div class="addr"><i class="bi bi-geo-alt-fill text-danger"></i> {{ $o->shipping_address }}@if ($o->delivery_zone_name)<br><small class="text-muted">{{ $o->delivery_zone_name }}</small>@endif</div>
            <div class="acts">
                <a href="tel:{{ $phone }}"><i class="bi bi-telephone-fill"></i>{{ __('courier.call') }}</a>
                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="wa"><i class="bi bi-whatsapp"></i>{{ __('courier.whatsapp') }}</a>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($o->shipping_address.' مصر') }}" target="_blank" rel="noopener"><i class="bi bi-map-fill"></i>{{ __('courier.map') }}</a>
            </div>
            <div class="collect {{ $toCollect ? '' : 'paid' }}">
                <span>{{ $toCollect ? __('courier.collect') : __('courier.paid') }}</span>
                <span dir="ltr">{{ $toCollect ? $money($o->total) : '✓' }}</span>
            </div>
            @if ($o->notes)<div class="small text-muted mt-2"><i class="bi bi-chat-left-text"></i> {{ $o->notes }}</div>@endif
            <div class="mt-3">
                @if ($o->status === 'shipped')
                    <form method="POST" action="{{ route('courier.delivered', $o) }}" onsubmit="return confirm(@js($toCollect ? __('courier.confirm_collect', ['amount' => $money($o->total)]) : __('courier.confirm_done')))">@csrf
                        <button class="btn btn-success big"><i class="bi bi-check2-circle"></i> {{ __('courier.mark_delivered') }}</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('courier.pickup', $o) }}">@csrf
                        <button class="btn btn-primary big"><i class="bi bi-box-seam"></i> {{ __('courier.mark_picked') }}</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="empty"><i class="bi bi-cup-hot d-block"></i>{{ __('courier.nothing') }}</div>
    @endforelse

    @if ($doneToday->isNotEmpty())
        <div class="section-t">{{ __('courier.done_today') }}</div>
        @foreach ($doneToday as $o)
            <div class="done"><span><i class="bi bi-check-circle-fill text-success"></i> <bdi>{{ $o->number }}</bdi> · {{ $o->customer_name }}</span><span class="text-muted">{{ $o->delivered_at->format('H:i') }}</span></div>
        @endforeach
    @endif
</main>
<script>setTimeout(() => location.reload(), 120000); // تحديث كل دقيقتين علشان الطلبات الجديدة</script>
</body>
</html>
