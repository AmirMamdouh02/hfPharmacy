<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::create([
            'code' => 'WELCOME10', 'type' => 'percent', 'value' => 10,
            'min_order_total' => 200, 'max_discount' => 100, 'per_user_limit' => 1,
        ]);

        Coupon::create([
            'code' => 'HF50', 'type' => 'fixed', 'value' => 50,
            'min_order_total' => 500, 'usage_limit' => 500,
            'expires_at' => now()->addMonths(2),
        ]);

        Coupon::create([
            'code' => 'BLACKFRIDAY', 'type' => 'percent', 'value' => 20,
            'min_order_total' => 300, 'max_discount' => 250,
            'starts_at' => now()->subDays(5), 'expires_at' => now()->addDays(3),
        ]);
    }
}
