<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * بيانات تجريبية لصيدليات H&F.
     * التشغيل: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                SettingSeeder::class,
                BranchSeeder::class,
                CatalogSeeder::class,
                UserSeeder::class,
                CouponSeeder::class,
                PrescriptionSeeder::class,
                OrderSeeder::class,
                PostSeeder::class,
                HealthConcernSeeder::class,
            ]);
        });
    }
}
