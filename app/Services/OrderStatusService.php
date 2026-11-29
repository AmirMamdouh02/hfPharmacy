<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\CustomerOrderNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * المسؤول الوحيد عن تغيير حالة الطلب.
 *
 * قواعد المخزون:
 * - المخزون بيتخصم من الفرع لما الطلب يتأكد (pending -> confirmed).
 * - لو الطلب اتلغى أو رجع بعد ما اتأكد، الكمية بترجع للفرع.
 * - الطلب اللي لسه pending ما بيحجزش مخزون.
 */
class OrderStatusService
{
    /** الحالات المسموح الانتقال ليها من كل حالة */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'delivered', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    /** الحالات اللي المخزون فيها متخصوم */
    private const STOCK_HELD = ['confirmed', 'processing', 'shipped', 'delivered'];

    public static function allowedNext(Order $order): array
    {
        $next = self::TRANSITIONS[$order->status] ?? [];

        // الاستلام من الفرع ما فيهوش شحن
        if ($order->delivery_type === 'pickup') {
            $next = array_values(array_diff($next, ['shipped']));
        }

        return $next;
    }

    public function transition(Order $order, string $to, ?User $by = null, ?string $note = null): Order
    {
        $order = DB::transaction(function () use ($order, $to, $by, $note) {
            /** @var Order $order */
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $order->status;

            if (! in_array($to, self::allowedNext($order), true)) {
                throw ValidationException::withMessages([
                    'status' => __('orders.err_transition', [
                        'from' => __('admin.status_'.$from),
                        'to' => __('admin.status_'.$to),
                    ]),
                ]);
            }

            // الطلب الأونلاين ما يتأكدش (ولا يتجهز) قبل ما الدفع يوصل
            if ($to === 'confirmed' && $order->awaitingOnlinePayment()) {
                throw ValidationException::withMessages(['status' => __('payments.err_not_paid')]);
            }

            $wasHeld = in_array($from, self::STOCK_HELD, true);
            $willHold = in_array($to, self::STOCK_HELD, true);

            if (! $wasHeld && $willHold) {
                $this->deductStock($order);
            } elseif ($wasHeld && ! $willHold) {
                $this->restoreStock($order);
            }

            $updates = ['status' => $to];

            if ($to === 'delivered') {
                $updates['delivered_at'] = now();
                // الدفع عند الاستلام: بيتعلّم مدفوع لما يتسلّم
                if ($order->payment_status === 'unpaid') {
                    $updates['payment_status'] = 'paid';
                }
            }

            // فلوس اتدفعت ولازم ترجع: الأونلاين بيستنى الأدمن يعمل استرداد من Paymob، والكاش بيرجع يدوي
            if (in_array($to, ['cancelled', 'returned'], true) && $order->payment_status === 'paid') {
                if ($order->payment_method === 'online') {
                    $updates['payment_status'] = 'refund_pending';
                } elseif ($to === 'returned') {
                    $updates['payment_status'] = 'refunded';
                }
            }

            $order->update($updates);

            // نقاط الولاء
            $loyalty = app(Loyalty::class);
            if ($to === 'delivered') {
                $loyalty->earn($order);
            } elseif (in_array($to, ['cancelled', 'returned'], true)) {
                $loyalty->undo($order, $to);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $to,
                'changed_by' => $by?->id,
                'note' => $note ?: null,
                'created_at' => now(),
            ]);

            return $order;
        });

        // نبلغ العميل بعد ما التغيير يتحفظ (إلا لو هو اللي عمل التغيير، زي إلغاء طلبه بنفسه)
        if ($order->user && (! $by || $by->id !== $order->user_id)) {
            $order->user->notify(new CustomerOrderNotification($order->load('branch'), $to));
        }

        return $order;
    }

    private function deductStock(Order $order): void
    {
        $items = $order->items()->whereNotNull('product_id')->with('product')->get();
        $stock = Stock::where('branch_id', $order->branch_id)
            ->whereIn('product_id', $items->pluck('product_id'))
            ->lockForUpdate()
            ->get()
            ->keyBy('product_id');

        // نتأكد إن كل الكميات متوفرة قبل ما نخصم أي حاجة
        $missing = [];
        foreach ($items->groupBy('product_id') as $productId => $lines) {
            $needed = $lines->sum('quantity');
            $available = $stock[$productId]->quantity ?? 0;
            if ($available < $needed) {
                $missing[] = __('orders.err_stock_line', [
                    'name' => $lines->first()->product?->name ?? $lines->first()->product_name,
                    'needed' => $needed,
                    'available' => $available,
                ]);
            }
        }

        if ($missing) {
            throw ValidationException::withMessages([
                'status' => __('orders.err_stock', ['branch' => $order->branch->name]).' '.implode('، ', $missing),
            ]);
        }

        foreach ($items as $item) {
            $stock[$item->product_id]->decrement('quantity', $item->quantity);
        }
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items()->whereNotNull('product_id')->get() as $item) {
            $row = Stock::firstOrCreate(
                ['branch_id' => $order->branch_id, 'product_id' => $item->product_id],
                ['quantity' => 0, 'low_stock_threshold' => 10],
            );
            $row->increment('quantity', $item->quantity);
        }
    }
}
