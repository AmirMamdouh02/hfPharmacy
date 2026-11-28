<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PrescriptionSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', 'customer')->inRandomOrder()->limit(12)->get();
        $branches = Branch::pluck('id');
        $statuses = ['pending', 'pending', 'pending', 'reviewing', 'approved', 'rejected'];

        foreach ($customers as $i => $customer) {
            $status = fake()->randomElement($statuses);
            $reviewed = ! in_array($status, ['pending', 'reviewing'], true);
            $createdAt = now()->subHours(fake()->numberBetween(1, 240));

            $rx = Prescription::create([
                'user_id' => $customer->id,
                // بعض الروشتات من غير فرع (العميل ما اختارش)
                'branch_id' => fake()->boolean(80) ? $branches->random() : null,
                'image' => $this->sampleImage($i + 1),
                'customer_notes' => fake()->boolean() ? 'محتاج البديل لو مش متوفر' : null,
                'status' => $status,
                'reviewed_by' => $status !== 'pending' ? User::where('role', 'pharmacist')->inRandomOrder()->value('id') : null,
                'pharmacist_notes' => $status === 'rejected' ? 'الروشتة غير واضحة، برجاء رفع صورة أوضح' : null,
                'reviewed_at' => $reviewed ? $createdAt->copy()->addMinutes(30) : null,
            ]);
            $rx->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }
    }

    /** صورة روشتة تجريبية (ورقة بخطوط) على الـ disk الخاص */
    private function sampleImage(int $n): string
    {
        $path = "prescriptions/sample-{$n}.png";
        $disk = Storage::disk(Prescription::DISK);

        if (! function_exists('imagecreatetruecolor')) {
            return $path; // من غير GD: الصفحة هتعرض "الصورة غير موجودة"
        }

        $w = 600;
        $h = 800;
        $img = imagecreatetruecolor($w, $h);
        $paper = imagecolorallocate($img, 255, 253, 246);
        $blue = imagecolorallocate($img, 1, 41, 112);
        $line = imagecolorallocate($img, 200, 210, 230);
        $ink = imagecolorallocate($img, 40, 60, 140);
        imagefill($img, 0, 0, $paper);

        imagefilledrectangle($img, 0, 0, $w, 90, $blue);
        imagestring($img, 5, 24, 20, 'Dr. Sample Clinic - H&F Demo', imagecolorallocate($img, 255, 255, 255));
        imagestring($img, 3, 24, 50, 'Tel: 0000000  |  Demo prescription #'.$n, imagecolorallocate($img, 220, 230, 255));
        imagestring($img, 5, 24, 120, 'Rx', $ink);

        for ($y = 170; $y < $h - 80; $y += 44) {
            imageline($img, 24, $y, $w - 24, $y, $line);
        }

        $meds = ['Panadol Extra 1x3', 'Augmentin 1g 1x2 / 7 days', 'Otrivin spray 2x1', 'Vitamin D3 5000 1/week', 'Antinal 1x4'];
        shuffle($meds);
        foreach (array_slice($meds, 0, 3) as $k => $text) {
            imagestring($img, 5, 50, 140 + ($k + 1) * 44 - 4, ($k + 1).'. '.$text, $ink);
        }

        imagestring($img, 3, $w - 200, $h - 60, 'Signature: ________', $blue);

        ob_start();
        imagepng($img);
        $disk->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }
}
