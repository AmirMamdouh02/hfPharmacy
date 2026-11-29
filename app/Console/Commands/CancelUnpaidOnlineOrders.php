<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * الطلبات الأونلاين اللي العميل ما دفعهاش في الوقت المحدد بتتلغي تلقائيًا
 * (علشان ما تفضلش معلّقة قدام الصيدلي). بيشتغل كل 10 دقايق من الـ scheduler.
 */
#[Signature('orders:cancel-unpaid')]
#[Description('Cancel online orders that were not paid within the allowed time')]
class CancelUnpaidOnlineOrders extends Command
{
    public function handle(OrderStatusService $status): int
    {
        $minutes = (int) config('services.paymob.unpaid_timeout_minutes', 120);
        $count = 0;

        Order::where('payment_method', 'online')
            ->where('payment_status', 'unpaid')
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->each(function (Order $order) use ($status, &$count) {
                // لو فيه محاولة دفع لسه مستنية رد Paymob نسيبه الدورة الجاية
                if ($order->payments()->where('status', 'pending')->where('updated_at', '>', now()->subMinutes(10))->exists()) {
                    return;
                }
                $status->transition($order, 'cancelled', null, __('payments.cancelled_unpaid'));
                $count++;
            });

        $this->info("Cancelled {$count} unpaid online order(s).");

        return self::SUCCESS;
    }
}
