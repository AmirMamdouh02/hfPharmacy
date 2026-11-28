<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Seeder;

class PrescriptionSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', 'customer')->inRandomOrder()->limit(12)->get();
        $branches = Branch::pluck('id');
        $statuses = ['pending', 'pending', 'pending', 'reviewing', 'approved', 'rejected', 'converted'];

        foreach ($customers as $customer) {
            $status = fake()->randomElement($statuses);
            $reviewed = ! in_array($status, ['pending', 'reviewing'], true);
            $createdAt = now()->subHours(fake()->numberBetween(1, 240));

            Prescription::create([
                'user_id' => $customer->id,
                'branch_id' => $branches->random(),
                'image' => 'prescriptions/sample.jpg',
                'customer_notes' => fake()->boolean() ? 'محتاج البديل لو مش متوفر' : null,
                'status' => $status,
                'reviewed_by' => $reviewed ? User::where('role', 'pharmacist')->inRandomOrder()->value('id') : null,
                'pharmacist_notes' => $status === 'rejected' ? 'الروشتة غير واضحة، برجاء رفع صورة أوضح' : null,
                'reviewed_at' => $reviewed ? $createdAt->copy()->addMinutes(30) : null,
            ])->forceFill(['created_at' => $createdAt])->saveQuietly();
        }
    }
}
