<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'name_ar' => 'فرع مدينة نصر', 'name_en' => 'Nasr City Branch', 'slug' => 'nasr-city',
                'city_ar' => 'القاهرة', 'city_en' => 'Cairo',
                'address_ar' => '12 شارع عباس العقاد، مدينة نصر', 'address_en' => '12 Abbas El Akkad St, Nasr City',
                'latitude' => 30.0596, 'longitude' => 31.3420, 'working_hours' => '24/7', 'delivery_fee' => 25,
            ],
            [
                'name_ar' => 'فرع المعادي', 'name_en' => 'Maadi Branch', 'slug' => 'maadi',
                'city_ar' => 'القاهرة', 'city_en' => 'Cairo',
                'address_ar' => '45 شارع 9، المعادي', 'address_en' => '45 Road 9, Maadi',
                'latitude' => 29.9602, 'longitude' => 31.2569, 'working_hours' => '09:00 - 03:00', 'delivery_fee' => 30,
            ],
            [
                'name_ar' => 'فرع الشيخ زايد', 'name_en' => 'Sheikh Zayed Branch', 'slug' => 'sheikh-zayed',
                'city_ar' => 'الجيزة', 'city_en' => 'Giza',
                'address_ar' => 'مول أركان، الشيخ زايد', 'address_en' => 'Arkan Mall, Sheikh Zayed',
                'latitude' => 30.0444, 'longitude' => 30.9819, 'working_hours' => '10:00 - 02:00', 'delivery_fee' => 35,
            ],
        ];

        foreach ($branches as $b) {
            Branch::create($b + ['phone' => '02'.fake()->numerify('########'), 'whatsapp' => '010'.fake()->numerify('########')]);
        }
    }
}
