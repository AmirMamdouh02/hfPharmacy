@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $money = fn ($v) => number_format((float) $v, 2);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('orders.invoice') }} {{ $order->number }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Nunito:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: {{ $isRtl ? '"Cairo"' : '"Nunito"' }}, sans-serif; color: #1f2937; margin: 0; background: #eef1f7; font-size: 14px; }
        .sheet { max-width: 800px; margin: 24px auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 0 30px rgba(27, 36, 100, .08); }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #2b3990; padding-bottom: 16px; margin-bottom: 20px; }
        .brand { font-size: 26px; font-weight: 700; color: #1b2464; }
        .brand small { display: block; font-size: 13px; color: #6b7280; font-weight: 400; }
        .inv-title { text-align: end; }
        .inv-title h1 { margin: 0; font-size: 22px; color: #2b3990; letter-spacing: 1px; }
        .muted { color: #6b7280; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .box { background: #f5f6fc; border-radius: 6px; padding: 12px 14px; }
        .box h3 { margin: 0 0 6px; font-size: 13px; color: #2b3990; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1b2464; color: #fff; padding: 8px 10px; font-size: 13px; text-align: start; }
        td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: end; white-space: nowrap; direction: ltr; }
        html[dir="rtl"] .num { text-align: left; }
        .totals { width: 300px; margin-inline-start: auto; margin-top: 14px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .grand { border-top: 2px solid #1b2464; margin-top: 6px; padding-top: 8px; font-size: 18px; font-weight: 700; color: #1b2464; }
        .foot { margin-top: 30px; text-align: center; font-size: 12px; color: #6b7280; border-top: 1px dashed #d1d5db; padding-top: 12px; }
        .toolbar { max-width: 800px; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
        .toolbar button { background: #2b3990; color: #fff; border: 0; border-radius: 6px; padding: 8px 18px; font: inherit; cursor: pointer; }
        .toolbar button.secondary { background: #fff; color: #1b2464; border: 1px solid #cdd3e4; }
        bdi { unicode-bidi: isolate; }
        @media print {
            body { background: #fff; }
            .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
            .toolbar { display: none; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="secondary" onclick="window.close()">{{ __('products.cancel') }}</button>
        <button onclick="window.print()">🖨 {{ __('orders.print') }}</button>
    </div>

    <div class="sheet">
        <div class="head">
            <div class="brand">
                {{ __('admin.brand') }}
                <small>{{ $order->branch->name }} — {{ $order->branch->address }}</small>
                @if ($order->branch->phone)<small><bdi>{{ $order->branch->phone }}</bdi></small>@endif
            </div>
            <div class="inv-title">
                <h1>{{ __('orders.invoice') }}</h1>
                <div><strong><bdi>{{ $order->number }}</bdi></strong></div>
                <div class="muted">{{ $order->created_at->translatedFormat('d M Y – H:i') }}</div>
            </div>
        </div>

        <div class="grid">
            <div class="box">
                <h3>{{ __('admin.customer') }}</h3>
                <div><strong>{{ $order->customer_name }}</strong></div>
                <div><bdi>{{ $order->customer_phone }}</bdi></div>
                @if ($order->shipping_address)<div class="muted">{{ $order->shipping_address }}</div>@endif
            </div>
            <div class="box">
                <h3>{{ __('orders.details') }}</h3>
                <div>{{ __('orders.delivery_'.$order->delivery_type) }}</div>
                <div>{{ __('orders.method_'.$order->payment_method) }} — {{ __('orders.payment_status_'.$order->payment_status) }}</div>
                <div>{{ __('admin.status') }}: {{ __('admin.status_'.$order->status) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('products.product') }}</th>
                    <th class="num">{{ __('products.fields.price') }}</th>
                    <th class="num">{{ __('orders.qty') }}</th>
                    <th class="num">{{ __('admin.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td class="num">{{ $money($item->unit_price) }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ $money($item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>{{ __('orders.subtotal') }}</span><span class="num">{{ $money($order->subtotal) }}</span></div>
            @if ((float) $order->discount > 0)
                <div><span>{{ __('orders.discount') }} @if ($order->coupon)(<bdi>{{ $order->coupon->code }}</bdi>)@endif</span><span class="num">− {{ $money($order->discount) }}</span></div>
            @endif
            @if ((float) $order->points_discount > 0)
                <div><span>{{ __('loyalty.points_discount') }}</span><span class="num">− {{ $money($order->points_discount) }}</span></div>
            @endif
            <div><span>{{ __('orders.delivery_fee') }}</span><span class="num">{{ $money($order->delivery_fee) }}</span></div>
            <div class="grand"><span>{{ __('admin.total') }}</span><span class="num">{{ $money($order->total) }} {{ __('admin.currency') }}</span></div>
        </div>

        <div class="foot">{{ __('orders.invoice_thanks') }}</div>
    </div>
</body>
</html>
