<?php

namespace App\Services;

use App\Http\Controllers\Store\PrescriptionController;
use App\Models\Address;
use Illuminate\Http\UploadedFile;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Prescription;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * حسابات إتمام الطلب وإنشاء الطلب.
 * المخزون ما بيتخصمش هنا؛ بيتخصم لما الصيدلية تأكد الطلب (OrderStatusService).
 */
class Checkout
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * الفروع الشغالة ومين فيها يقدر يجهز السلة كلها.
     *
     * @return Collection<int, object{branch: Branch, can_fulfill: bool, missing: int}>
     */
    public function branches(Collection $lines): Collection
    {
        $stock = Stock::query()
            ->whereIn('product_id', $lines->pluck('product.id'))
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
            ->get()
            ->groupBy('branch_id');

        return Branch::where('is_active', true)->with(['zones' => fn ($q) => $q->where('is_active', true)])->orderBy('id')->get()->map(function (Branch $branch) use ($lines, $stock) {
            $rows = ($stock[$branch->id] ?? collect())->keyBy('product_id');
            $missing = $lines->filter(fn ($l) => ($rows[$l->product->id]->quantity ?? 0) < $l->qty)->count();

            return (object) ['branch' => $branch, 'can_fulfill' => $missing === 0, 'missing' => $missing];
        });
    }

    /**
     * @return array{subtotal: float, discount: float, delivery_fee: float, total: float, coupon: ?Coupon, coupon_error: ?string, free_delivery: bool}
     */
    public function quote(float $subtotal, ?Branch $branch, string $deliveryType, ?string $couponCode, ?User $user, ?\App\Models\DeliveryZone $zone = null, bool $usePoints = false, ?float $earnBase = null): array
    {
        $coupon = null;
        $couponError = null;
        $discount = 0.0;

        if (filled($couponCode)) {
            $coupon = Coupon::where('code', strtoupper(trim($couponCode)))->first();

            if (! $coupon || $coupon->state() !== 'active') {
                $couponError = __('checkout.coupon_invalid');
                $coupon = null;
            } elseif ($subtotal < (float) $coupon->min_order_total) {
                $couponError = __('checkout.coupon_min', ['amount' => number_format((float) $coupon->min_order_total)]);
                $coupon = null;
            } elseif (! $coupon->isValidFor($subtotal, $user)) {
                $couponError = __('checkout.coupon_used');
                $coupon = null;
            } else {
                $discount = $coupon->discountFor($subtotal, $user);
            }
        }

        $freeOver = (float) Setting::get('free_delivery_over', 0);
        $free = $deliveryType === 'pickup' || ($freeOver > 0 && $subtotal >= $freeOver);
        // سعر التوصيل: سعر المنطقة لو الفرع عامل مناطق، وإلا سعر الفرع
        $baseFee = $zone && $branch && $zone->branch_id === $branch->id ? (float) $zone->fee : (float) ($branch?->delivery_fee ?? 0);
        $fee = $free || ! $branch ? 0.0 : $baseFee;

        // نقاط الولاء: بتتحسب على المبلغ بعد الكوبون (من غير التوصيل)
        $afterCoupon = max(0, $subtotal - $discount);
        $redeemable = Loyalty::redeemable($user, $afterCoupon);
        $points = $usePoints ? $redeemable : ['points' => 0, 'discount' => 0.0];
        $payable = max(0, $afterCoupon - $points['discount']);

        return [
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'points_used' => $points['points'],
            'points_discount' => round($points['discount'], 2),
            'points_available' => $redeemable['points'],
            'points_available_value' => $redeemable['discount'],
            // كل منتج بنسبة قسمه (earnBase من السلة)، وإلا النسبة العامة
            'points_to_earn' => $earnBase === null ? Loyalty::pointsFor($payable) : Loyalty::pointsForBase($earnBase, $subtotal, $payable),
            'delivery_fee' => round($fee, 2),
            'total' => round($payable + $fee, 2),
            'coupon' => $coupon,
            'coupon_error' => $couponError,
            'free_delivery' => $free && $deliveryType === 'delivery',
        ];
    }

    /** طرق الدفع المفعّلة من الإعدادات */
    public static function paymentMethods(): array
    {
        $methods = array_filter(['cash', 'card', 'wallet', 'online'], fn ($m) => Setting::get('payment_'.$m, $m === 'cash' ? '1' : '0') === '1');

        // الدفع الأونلاين بيظهر بس لو مفاتيح Paymob متظبطة في .env
        if (! \App\Services\Payments\Paymob::configured()) {
            $methods = array_diff($methods, ['online']);
        }

        return array_values($methods);
    }

    public static function pickupAllowed(): bool
    {
        return Setting::get('allow_pickup', '1') === '1';
    }

    /**
     * ينشئ الطلب. $data متحقق منه في الكنترولر.
     */
    public function place(User $user, array $data, ?Prescription $prescription, ?UploadedFile $rxUpload = null): Order
    {
        $summary = $this->cart->summary();
        $lines = $summary['lines'];

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('checkout.cart_empty')]);
        }

        $min = (float) Setting::get('min_order_total', 0);
        if ($summary['subtotal'] < $min) {
            throw ValidationException::withMessages(['cart' => __('store.min_order', ['amount' => number_format($min).' '.__('admin.currency')])]);
        }

        if ($summary['has_rx'] && ! $prescription && ! $rxUpload) {
            throw ValidationException::withMessages(['prescription' => __('checkout.rx_needed')]);
        }

        $branch = Branch::where('is_active', true)->findOrFail($data['branch_id']);
        $fulfil = $this->branches($lines)->firstWhere('branch.id', $branch->id);
        if (! $fulfil?->can_fulfill) {
            throw ValidationException::withMessages(['branch_id' => __('checkout.branch_cannot')]);
        }

        // المنطقة لازم تبقى من مناطق الفرع ده (لو الفرع عامل مناطق)
        $zone = null;
        if ($data['delivery_type'] === 'delivery' && $branch->zones()->where('is_active', true)->exists()) {
            $zone = $branch->zones()->where('is_active', true)->find($data['delivery_zone_id'] ?? 0);
            if (! $zone) {
                throw ValidationException::withMessages(['delivery_zone_id' => __('checkout.zone_required')]);
            }
        }

        $quote = $this->quote($summary['subtotal'], $branch, $data['delivery_type'], $data['coupon'] ?? null, $user, $zone, ! empty($data['use_points']), $summary['points_base']);
        if (filled($data['coupon'] ?? null) && $quote['coupon_error']) {
            throw ValidationException::withMessages(['coupon' => $quote['coupon_error']]);
        }

        $address = null;
        if ($data['delivery_type'] === 'delivery') {
            $address = Address::where('user_id', $user->id)->findOrFail($data['address_id']);
        }

        // كل الشروط عدّت: نرفع صورة الروشتة الجديدة (لو فيه)
        if ($rxUpload) {
            $prescription = PrescriptionController::saveUpload($user->id, $rxUpload, $branch->id, $data['notes'] ?? null);
        }

        $order = DB::transaction(function () use ($user, $data, $lines, $branch, $quote, $address, $prescription, $zone) {
            $order = Order::create([
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'delivery_zone_id' => $zone?->id,
                'delivery_zone_name' => $zone?->name_ar,
                'coupon_id' => $quote['coupon']?->id,
                'prescription_id' => $prescription?->id,
                'status' => 'pending',
                'delivery_type' => $data['delivery_type'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'customer_name' => $address?->recipient_name ?? $user->name,
                'customer_phone' => $address?->phone ?? $user->phone,
                'shipping_address' => $address?->toLine(),
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'points_used' => $quote['points_used'],
                'points_discount' => $quote['points_discount'],
                'delivery_fee' => $quote['delivery_fee'],
                'total' => $quote['total'],
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($lines->map(fn ($l) => [
                'product_id' => $l->product->id,
                'product_name' => $l->product->name_ar,
                'unit_price' => $l->price,
                'quantity' => $l->qty,
                'total' => $l->total,
            ])->all());

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'pending',
                'changed_by' => $user->id,
                'note' => __('checkout.placed_online'),
                'created_at' => now(),
            ]);

            // النقاط المستخدمة بتتخصم من الرصيد مع الطلب
            if ($quote['points_used'] > 0) {
                app(Loyalty::class)->record($user, 'redeem', -$quote['points_used'], $order);
            }

            // الروشتة تتربط بفرع الطلب علشان صيدلي الفرع يشوفها
            if ($prescription && ! $prescription->branch_id) {
                $prescription->update(['branch_id' => $branch->id]);
            }

            return $order;
        });

        $this->cart->clear();

        // الأدوية الشهرية اللي اتطلبت: الميعاد الجاي من النهارده
        foreach ($user->refillReminders()->whereIn('product_id', $lines->pluck('product.id'))->get() as $r) {
            $r->update(['next_date' => today()->addDays($r->interval_days), 'last_notified_for' => null]);
        }

        $order = $order->fresh(['branch']);
        $user->notify(new \App\Notifications\CustomerOrderNotification($order, 'placed'));

        return $order;
    }
}
