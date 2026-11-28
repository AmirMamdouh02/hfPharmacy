<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'store_name_ar' => 'صيدليات H&F',
            'store_name_en' => 'H&F Pharmacies',
            'hotline' => '19xxx',
            'whatsapp' => '01000000000',
            'email' => 'info@hf-pharmacy.test',
            'currency' => 'EGP',
            'free_delivery_over' => '500',
            'min_order_total' => '100',
            'facebook' => '',
            'instagram' => '',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
