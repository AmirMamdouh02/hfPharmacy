<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // الأدمن (الإيميل والباسورد من .env: ADMIN_EMAIL / ADMIN_PASSWORD)
        User::create([
            'name' => 'مدير النظام',
            'email' => env('ADMIN_EMAIL', 'admin@hf-pharmacy.test'),
            'phone' => '01000000000',
            'password' => env('ADMIN_PASSWORD') ?: str()->random(16),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // مدير وصيدلي لكل فرع (الباسورد من .env: PHARMACIST_PASSWORD)
        foreach (Branch::all() as $branch) {
            User::factory()->create([
                'name' => 'د. '.fake()->firstName(),
                'email' => "manager.{$branch->slug}@hf-pharmacy.test",
                'role' => 'manager',
                'branch_id' => $branch->id,
                'password' => env('PHARMACIST_PASSWORD') ?: str()->random(16),
            ]);

            User::factory()->create([
                'name' => 'د. '.fake()->firstName(),
                'email' => "pharmacist.{$branch->slug}@hf-pharmacy.test",
                'role' => 'pharmacist',
                'branch_id' => $branch->id,
                'password' => env('PHARMACIST_PASSWORD') ?: str()->random(16),
            ]);
        }

        // طبيب تجريبي للوحة الأطباء (نفس باسورد الصيادلة)
        User::factory()->create([
            'name' => 'أحمد سالم',
            'email' => 'doctor@hf-pharmacy.test',
            'role' => 'doctor',
            'specialty' => 'باطنة',
            'branch_id' => Branch::orderBy('id')->value('id'),
            'password' => env('PHARMACIST_PASSWORD') ?: str()->random(16),
        ]);

        // عملاء + عناوين
        $areas = [
            ['القاهرة', 'مدينة نصر'], ['القاهرة', 'المعادي'], ['القاهرة', 'مصر الجديدة'],
            ['الجيزة', 'الشيخ زايد'], ['الجيزة', 'الدقي'], ['الجيزة', '6 أكتوبر'],
        ];

        User::factory(60)->create()->each(function (User $user) use ($areas) {
            $user->forceFill(['created_at' => now()->subDays(fake()->numberBetween(0, 365))])->saveQuietly();

            [$city, $area] = fake()->randomElement($areas);
            Address::create([
                'user_id' => $user->id,
                'label' => 'البيت',
                'recipient_name' => $user->name,
                'phone' => $user->phone,
                'city' => $city,
                'area' => $area,
                'street' => 'شارع '.fake()->numberBetween(1, 120),
                'building' => (string) fake()->numberBetween(1, 60),
                'floor' => (string) fake()->numberBetween(1, 12),
                'apartment' => (string) fake()->numberBetween(1, 30),
                'is_default' => true,
            ]);
        });
    }
}
