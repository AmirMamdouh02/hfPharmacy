<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CustomerPrescriptionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionService
{
    /**
     * تغيير حالة المراجعة (قيد المراجعة / موافقة / رفض).
     * الرفض لازم يكون معاه سبب علشان يتبعت للعميل.
     */
    public function review(Prescription $rx, string $to, User $by, ?string $note = null): Prescription
    {
        if (! in_array($to, Prescription::TRANSITIONS[$rx->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => __('prescriptions.err_transition', [
                    'from' => __('prescriptions.status_'.$rx->status),
                    'to' => __('prescriptions.status_'.$to),
                ]),
            ]);
        }

        if ($to === 'rejected' && blank($note)) {
            throw ValidationException::withMessages(['pharmacist_notes' => __('prescriptions.err_reject_reason')]);
        }

        $rx->update([
            'status' => $to,
            'reviewed_by' => $by->id,
            'reviewed_at' => $to === 'reviewing' ? $rx->reviewed_at : now(),
            // الصيدلي ممكن يسيب الملاحظة فاضية في المراجعة/الموافقة، فما نمسحش ملاحظة قديمة
            'pharmacist_notes' => filled($note) ? $note : $rx->pharmacist_notes,
            // لو الروشتة ملهاش فرع، بتتربط بفرع الصيدلي اللي بيراجعها
            'branch_id' => $rx->branch_id ?? $by->branch_id,
        ]);

        // العميل بيتبلغ بالنتيجة (الموافقة أو الرفض والسبب)، مش بـ "بدأت المراجعة"
        if (in_array($to, ['approved', 'rejected'], true)) {
            $rx->user?->notify(new CustomerPrescriptionNotification($rx, $to));
        }

        return $rx;
    }

    /**
     * تحويل الروشتة لطلب (قيد الانتظار) بالمنتجات اللي الصيدلي اختارها.
     * التأكيد وخصم المخزون بيتم بعد كده من صفحة الطلب كالعادة.
     *
     * @param  array{branch_id:int, delivery_type:string, payment_method:string, customer_phone:string,
     *               shipping_address:?string, notes:?string, items: array<int, array{product_id:int, quantity:int}>}  $data
     */
    public function convertToOrder(Prescription $rx, array $data, User $by): Order
    {
        $order = DB::transaction(function () use ($rx, $data, $by) {
            $rx = Prescription::whereKey($rx->id)->lockForUpdate()->firstOrFail();

            if (! $rx->canConvert()) {
                throw ValidationException::withMessages(['status' => __('prescriptions.err_cannot_convert')]);
            }

            $branch = Branch::findOrFail($data['branch_id']);

            // نجمع الكميات لو نفس المنتج اتكرر
            $lines = collect($data['items'])
                ->groupBy('product_id')
                ->map(fn ($rows) => (int) $rows->sum('quantity'));

            $products = Product::whereIn('id', $lines->keys())->where('is_active', true)->get()->keyBy('id');
            if ($products->count() !== $lines->count()) {
                throw ValidationException::withMessages(['items' => __('prescriptions.err_inactive_product')]);
            }

            $items = [];
            $subtotal = 0;
            foreach ($lines as $productId => $qty) {
                $product = $products[$productId];
                $price = (float) $product->final_price;
                $subtotal += $price * $qty;
                $items[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name_ar,
                    'unit_price' => $price,
                    'quantity' => $qty,
                    'total' => $price * $qty,
                ];
            }

            $freeOver = (float) Setting::get('free_delivery_over', 0);
            $deliveryFee = $data['delivery_type'] === 'pickup' || ($freeOver > 0 && $subtotal >= $freeOver)
                ? 0
                : (float) $branch->delivery_fee;

            $order = Order::create([
                'user_id' => $rx->user_id,
                'branch_id' => $branch->id,
                'prescription_id' => $rx->id,
                'status' => 'pending',
                'delivery_type' => $data['delivery_type'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'customer_name' => $rx->user->name,
                'customer_phone' => $data['customer_phone'],
                'shipping_address' => $data['delivery_type'] === 'pickup' ? null : $data['shipping_address'],
                'subtotal' => $subtotal,
                'discount' => 0,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
                'notes' => $data['notes'] ?? null,
            ]);
            $order->items()->createMany($items);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'pending',
                'changed_by' => $by->id,
                'note' => __('prescriptions.order_note', ['code' => $rx->code]),
                'created_at' => now(),
            ]);

            $rx->update([
                'status' => 'converted',
                'branch_id' => $branch->id,
                'reviewed_by' => $by->id,
                'reviewed_at' => $rx->reviewed_at ?? now(),
            ]);

            return $order;
        });

        $rx->refresh()->user?->notify(new CustomerPrescriptionNotification($rx, 'converted', $order));

        return $order;
    }
}
