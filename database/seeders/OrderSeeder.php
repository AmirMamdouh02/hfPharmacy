<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', 'customer')->with('addresses')->get();
        $branches = Branch::all();
        $products = Product::all();
        $coupons = Coupon::all();

        // ~300 طلب موزعين على آخر 90 يوم، وأكتر في الأيام الأخيرة
        for ($n = 0; $n < 300; $n++) {
            $daysAgo = (int) floor(90 * (fake()->randomFloat(4, 0, 1) ** 1.6));
            // اليوم: من بداية اليوم لحد دلوقتي بس (من غير أوقات في المستقبل)
            $createdAt = $daysAgo === 0
                ? now()->subMinutes(fake()->numberBetween(0, max(1, (int) now()->startOfDay()->diffInMinutes(now()) - 1)))
                : now()->subDays($daysAgo)->setTime(fake()->numberBetween(8, 23), fake()->numberBetween(0, 59));

            $customer = $customers->random();
            $branch = $branches->random();
            $address = $customer->addresses->first();

            $status = match (true) {
                $daysAgo === 0 => fake()->randomElement(['pending', 'pending', 'confirmed', 'processing', 'shipped', 'delivered']),
                $daysAgo <= 2 => fake()->randomElement(['processing', 'shipped', 'delivered', 'delivered', 'cancelled']),
                default => fake()->randomElement(array_merge(array_fill(0, 12, 'delivered'), ['cancelled', 'returned'])),
            };

            $lines = $products->random(fake()->numberBetween(1, 4));
            $subtotal = 0;
            $items = [];
            foreach ($lines as $product) {
                $qty = fake()->numberBetween(1, 3);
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

            $coupon = fake()->boolean(15) ? $coupons->random() : null;
            $discount = $coupon ? min($subtotal, $coupon->type === 'percent'
                ? min($subtotal * $coupon->value / 100, $coupon->max_discount ?? PHP_INT_MAX)
                : (float) $coupon->value) : 0;

            $pickup = fake()->boolean(20);
            $deliveryFee = $pickup || $subtotal >= 500 ? 0 : (float) $branch->delivery_fee;

            $order = Order::create([
                'user_id' => $customer->id,
                'branch_id' => $branch->id,
                'coupon_id' => $coupon?->id,
                'status' => $status,
                'delivery_type' => $pickup ? 'pickup' : 'delivery',
                'payment_method' => fake()->randomElement(['cash', 'cash', 'cash', 'card', 'wallet']),
                'payment_status' => $status === 'delivered' ? 'paid' : ($status === 'returned' ? 'refunded' : 'unpaid'),
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'shipping_address' => $pickup ? null : $address?->toLine(),
                'subtotal' => $subtotal,
                'discount' => round($discount, 2),
                'delivery_fee' => $deliveryFee,
                'total' => round($subtotal - $discount + $deliveryFee, 2),
                'delivered_at' => $status === 'delivered' ? $createdAt->copy()->addHours(2) : null,
            ]);
            $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
            $order->items()->createMany($items);

            OrderStatusHistory::create(['order_id' => $order->id, 'status' => 'pending', 'created_at' => $createdAt]);
            if ($status !== 'pending') {
                OrderStatusHistory::create(['order_id' => $order->id, 'status' => $status, 'created_at' => $createdAt->copy()->addHour()]);
            }
        }
    }
}
