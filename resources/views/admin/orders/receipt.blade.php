@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $store = \App\Models\Setting::get('store_name_'.$locale) ?: __('admin.brand');
    $hotline = \App\Models\Setting::get('hotline');
    $m = fn ($v) => number_format((float) $v, 2);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $order->number }}</title>
    <style>
        /* إيصال حراري: عرض الورق 58 أو 80 مم، أبيض وأسود، من غير هوامش */
        @page { size: {{ $width }}mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eee; font-family: Tahoma, "Segoe UI", Arial, sans-serif; color: #000; }
        .paper { width: {{ $width }}mm; margin: 12px auto; background: #fff; padding: 4mm {{ $width === 58 ? 2 : 4 }}mm; font-size: {{ $width === 58 ? 10.5 : 12 }}px; line-height: 1.45; }
        .c { text-align: center; }
        .b { font-weight: 700; }
        .big { font-size: 1.35em; }
        .muted { font-size: .9em; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 1px 0; }
        td.n { text-align: end; white-space: nowrap; direction: ltr; }
        .item-name { font-weight: 700; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .row span:last-child { direction: ltr; white-space: nowrap; }
        .total { font-size: 1.3em; font-weight: 700; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 0; margin-top: 4px; }
        .tools { text-align: center; margin: 10px; font-family: sans-serif; }
        .tools button { font-size: 14px; padding: 8px 18px; cursor: pointer; }
        @media print { body { background: #fff; } .paper { margin: 0; } .tools { display: none; } }
    </style>
</head>
<body>
<div class="tools"><button onclick="window.print()">🖨 {{ __('orders.print_receipt') }} ({{ $width }}mm)</button></div>
<div class="paper">
    <div class="c b big">{{ $store }}</div>
    <div class="c muted">{{ $order->branch->name }}@if ($order->branch->phone) · <bdi>{{ $order->branch->phone }}</bdi>@endif</div>
    @if ($hotline)<div class="c muted"><bdi>{{ $hotline }}</bdi></div>@endif
    <hr>
    <div class="row"><span>{{ __('orders.order') }}</span><span class="b">{{ $order->number }}</span></div>
    <div class="row"><span>{{ __('orders.created_at') }}</span><span>{{ $order->created_at->format('Y-m-d H:i') }}</span></div>
    <div class="row"><span>{{ __('admin.customer') }}</span><span>{{ $order->customer_name }}</span></div>
    <div class="row"><span></span><span>{{ $order->customer_phone }}</span></div>
    <hr>
    <table>
        @foreach ($order->items as $item)
            <tr><td colspan="2" class="item-name">{{ $item->product_name }}</td></tr>
            <tr>
                <td class="muted">{{ $item->quantity }} × {{ $m($item->unit_price) }}</td>
                <td class="n">{{ $m($item->total) }}</td>
            </tr>
        @endforeach
    </table>
    <hr>
    <div class="row"><span>{{ __('orders.subtotal') }}</span><span>{{ $m($order->subtotal) }}</span></div>
    @if ((float) $order->discount > 0)
        <div class="row"><span>{{ __('orders.discount') }} @if ($order->coupon)(<bdi>{{ $order->coupon->code }}</bdi>)@endif</span><span>-{{ $m($order->discount) }}</span></div>
    @endif
    @if ((float) ($order->points_discount ?? 0) > 0)
        <div class="row"><span>{{ __('loyalty.points_discount') }}</span><span>-{{ $m($order->points_discount) }}</span></div>
    @endif
    @if ($order->delivery_type === 'delivery')
        <div class="row"><span>{{ __('orders.delivery_fee') }}</span><span>{{ (float) $order->delivery_fee > 0 ? $m($order->delivery_fee) : __('orders.free') }}</span></div>
    @endif
    <div class="row total"><span>{{ __('admin.total') }}</span><span>{{ $m($order->total) }} {{ __('admin.currency') }}</span></div>
    <div class="row muted"><span>{{ __('orders.payment') }}</span><span>{{ __('orders.method_'.$order->payment_method) }} · {{ __('orders.payment_status_'.$order->payment_status) }}</span></div>
    <div class="row muted"><span>{{ __('orders.delivery') }}</span><span>{{ __('orders.delivery_'.$order->delivery_type) }}@if ($order->delivery_zone_name) · {{ $order->delivery_zone_name }}@endif</span></div>
    @if ($order->shipping_address)
        <hr>
        <div class="muted">{{ $order->shipping_address }}</div>
    @endif
    <hr>
    <div class="c muted">{{ __('orders.receipt_thanks') }}</div>
    <div class="c muted" dir="ltr">{{ url('/') }}</div>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
