<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // ===== الأقسام =====
        $categories = [
            'medicines' => ['الأدوية', 'Medicines', 'bi-capsule', [
                'pain-relief' => ['المسكنات وخافض الحرارة', 'Pain Relief & Fever'],
                'cold-flu' => ['البرد والإنفلونزا', 'Cold & Flu'],
                'antibiotics' => ['المضادات الحيوية', 'Antibiotics'],
                'chronic' => ['الأمراض المزمنة', 'Chronic Conditions'],
                'digestive' => ['الجهاز الهضمي', 'Digestive Health'],
            ]],
            'skincare' => ['العناية بالبشرة', 'Skin Care', 'bi-droplet', [
                'cleansers' => ['منظفات البشرة', 'Cleansers'],
                'sunscreen' => ['واقي الشمس', 'Sunscreen'],
                'moisturizers' => ['المرطبات', 'Moisturizers'],
            ]],
            'mother-baby' => ['الأم والطفل', 'Mother & Baby', 'bi-balloon-heart', [
                'diapers' => ['الحفاضات', 'Diapers'],
                'baby-milk' => ['ألبان الأطفال', 'Baby Formula'],
            ]],
            'vitamins' => ['الفيتامينات والمكملات', 'Vitamins & Supplements', 'bi-heart-pulse', []],
            'devices' => ['الأجهزة الطبية', 'Medical Devices', 'bi-activity', []],
            'personal-care' => ['العناية الشخصية', 'Personal Care', 'bi-stars', []],
        ];

        $cat = [];
        $order = 0;
        foreach ($categories as $slug => [$ar, $en, $icon, $children]) {
            $parent = Category::create([
                'name_ar' => $ar, 'name_en' => $en, 'slug' => $slug, 'icon' => $icon, 'sort_order' => ++$order,
            ]);
            $cat[$slug] = $parent->id;
            $i = 0;
            foreach ($children as $childSlug => [$cAr, $cEn]) {
                $cat[$childSlug] = Category::create([
                    'parent_id' => $parent->id, 'name_ar' => $cAr, 'name_en' => $cEn,
                    'slug' => $childSlug, 'sort_order' => ++$i,
                ])->id;
            }
        }

        // ===== الماركات =====
        $brandNames = [
            'gsk' => ['جي إس كي', 'GSK'], 'pharco' => ['فاركو', 'Pharco'], 'eva' => ['إيفا فارما', 'Eva Pharma'],
            'amoun' => ['أمون', 'Amoun'], 'lrp' => ['لاروش بوزيه', 'La Roche-Posay'], 'cerave' => ['سيرافي', 'CeraVe'],
            'vichy' => ['فيشي', 'Vichy'], 'pampers' => ['بامبرز', 'Pampers'], 'nestle' => ['نستله', 'Nestlé'],
            'centrum' => ['سنتروم', 'Centrum'], 'omron' => ['أومرون', 'Omron'], 'merck' => ['ميرك', 'Merck'],
            'novo' => ['نوفو نورديسك', 'Novo Nordisk'], 'sanofi' => ['سانوفي', 'Sanofi'], 'bayer' => ['باير', 'Bayer'],
        ];
        $brand = [];
        foreach ($brandNames as $slug => [$ar, $en]) {
            $brand[$slug] = Brand::create(['name_ar' => $ar, 'name_en' => $en, 'slug' => $slug])->id;
        }

        // ===== المنتجات =====
        // [category, brand, name_ar, name_en, ingredient, form, strength, pack, rx, price, sale]
        $products = [
            ['pain-relief', 'gsk', 'بنادول إكسترا', 'Panadol Extra', 'Paracetamol + Caffeine', 'Tablets', '500/65mg', '24 Tab', false, 54, null],
            ['pain-relief', 'gsk', 'بنادول أدفانس', 'Panadol Advance', 'Paracetamol', 'Tablets', '500mg', '24 Tab', false, 48, null],
            ['pain-relief', 'pharco', 'كيتوفان', 'Ketofan', 'Ketoprofen', 'Capsules', '50mg', '20 Cap', false, 37, null],
            ['pain-relief', 'bayer', 'أسبرين بروتكت', 'Aspirin Protect', 'Acetylsalicylic acid', 'Tablets', '100mg', '30 Tab', false, 45, 40],
            ['cold-flu', 'eva', 'كونجستال', 'Congestal', 'Paracetamol + Pseudoephedrine', 'Tablets', '', '20 Tab', false, 39, null],
            ['cold-flu', 'amoun', 'ميوكوسولفان شراب', 'Mucosolvan Syrup', 'Ambroxol', 'Syrup', '15mg/5ml', '120 ml', false, 42, null],
            ['cold-flu', 'gsk', 'أوتريفين بخاخ', 'Otrivin Spray', 'Xylometazoline', 'Nasal Spray', '0.1%', '10 ml', false, 58, null],
            ['antibiotics', 'gsk', 'أوجمنتين', 'Augmentin', 'Amoxicillin + Clavulanic acid', 'Tablets', '1g', '14 Tab', true, 152, null],
            ['antibiotics', 'pharco', 'زيثروماكس', 'Zithromax', 'Azithromycin', 'Tablets', '500mg', '3 Tab', true, 118, null],
            ['antibiotics', 'eva', 'سيبروباي', 'Ciprobay', 'Ciprofloxacin', 'Tablets', '500mg', '10 Tab', true, 96, null],
            ['chronic', 'merck', 'كونكور', 'Concor', 'Bisoprolol', 'Tablets', '5mg', '30 Tab', true, 87, null],
            ['chronic', 'merck', 'جلوكوفاج', 'Glucophage', 'Metformin', 'Tablets', '1000mg', '30 Tab', true, 64, null],
            ['chronic', 'novo', 'ميكستارد 30 إنسولين', 'Insulin Mixtard 30', 'Human Insulin', 'Injection', '100 IU/ml', '10 ml Vial', true, 185, null],
            ['chronic', 'sanofi', 'لانتوس سولوستار', 'Lantus SoloStar', 'Insulin Glargine', 'Pen', '100 IU/ml', '5 Pens', true, 1450, null],
            ['digestive', 'amoun', 'أنتينال', 'Antinal', 'Nifuroxazide', 'Capsules', '200mg', '24 Cap', false, 34, null],
            ['digestive', 'eva', 'نيكسيوم', 'Nexium', 'Esomeprazole', 'Tablets', '40mg', '14 Tab', true, 168, 150],
            ['digestive', 'pharco', 'جافيسكون', 'Gaviscon', 'Sodium Alginate', 'Suspension', '', '200 ml', false, 95, null],
            ['cleansers', 'lrp', 'لاروش بوزيه إيفاكلار جل', 'La Roche-Posay Effaclar Gel', '', 'Gel', '', '200 ml', false, 890, 799],
            ['cleansers', 'cerave', 'سيرافي غسول مرطب', 'CeraVe Hydrating Cleanser', '', 'Cleanser', '', '236 ml', false, 650, null],
            ['sunscreen', 'lrp', 'أنثيليوس واقي شمس SPF50+', 'Anthelios SPF50+', '', 'Fluid', 'SPF50+', '50 ml', false, 1150, null],
            ['sunscreen', 'vichy', 'فيشي كابيتال سولاي', 'Vichy Capital Soleil SPF50', '', 'Cream', 'SPF50', '50 ml', false, 980, 899],
            ['moisturizers', 'cerave', 'سيرافي كريم مرطب', 'CeraVe Moisturizing Cream', '', 'Cream', '', '340 g', false, 820, null],
            ['moisturizers', 'vichy', 'فيشي مينرال 89', 'Vichy Mineral 89', 'Hyaluronic Acid', 'Serum', '', '50 ml', false, 1350, null],
            ['diapers', 'pampers', 'بامبرز بريميوم كير مقاس 4', 'Pampers Premium Care Size 4', '', 'Diapers', 'Size 4', '52 Pcs', false, 720, 680],
            ['diapers', 'pampers', 'بامبرز بيبي دراي مقاس 3', 'Pampers Baby Dry Size 3', '', 'Diapers', 'Size 3', '64 Pcs', false, 610, null],
            ['baby-milk', 'nestle', 'نان أوبتي برو 1', 'NAN Optipro 1', '', 'Powder', '', '400 g', false, 310, null],
            ['baby-milk', 'nestle', 'نان أوبتي برو 2', 'NAN Optipro 2', '', 'Powder', '', '400 g', false, 300, null],
            ['vitamins', 'centrum', 'سنتروم ملتي فيتامين', 'Centrum Multivitamin', 'Multivitamins', 'Tablets', '', '30 Tab', false, 465, null],
            ['vitamins', 'eva', 'فيتامين د3 5000', 'Vitamin D3 5000 IU', 'Cholecalciferol', 'Capsules', '5000 IU', '30 Cap', false, 120, null],
            ['vitamins', 'amoun', 'أوميجا 3 بلس', 'Omega 3 Plus', 'Fish Oil', 'Softgels', '1000mg', '30 Caps', false, 210, 185],
            ['vitamins', 'pharco', 'فيروجلوبين', 'Feroglobin', 'Iron + Vitamins', 'Capsules', '', '30 Cap', false, 175, null],
            ['devices', 'omron', 'جهاز ضغط أومرون M2', 'Omron M2 BP Monitor', '', 'Device', '', '1 Pc', false, 1850, 1699],
            ['devices', 'omron', 'ترمومتر ديجيتال أومرون', 'Omron Digital Thermometer', '', 'Device', '', '1 Pc', false, 240, null],
            ['devices', 'bayer', 'جهاز سكر كونتور بلس', 'Contour Plus Glucometer', '', 'Device', '', '1 Pc', false, 690, null],
            ['personal-care', 'gsk', 'سنسوداين معجون أسنان', 'Sensodyne Toothpaste', '', 'Toothpaste', '', '75 ml', false, 115, null],
            ['personal-care', 'eva', 'إيفا مزيل عرق', 'Eva Deodorant', '', 'Roll-on', '', '50 ml', false, 65, null],
        ];

        $branchIds = Branch::pluck('id');

        foreach ($products as $i => [$c, $b, $ar, $en, $ing, $form, $str, $pack, $rx, $price, $sale]) {
            $product = Product::create([
                'category_id' => $cat[$c],
                'brand_id' => $brand[$b],
                'name_ar' => $ar,
                'name_en' => $en,
                'slug' => Str::slug($en),
                'sku' => 'HF-'.str_pad($i + 1, 5, '0', STR_PAD_LEFT),
                'barcode' => '622'.fake()->numerify('##########'),
                'description_ar' => "{$ar} - {$pack}",
                'description_en' => "{$en} - {$pack}",
                'active_ingredient' => $ing ?: null,
                'dosage_form' => $form ?: null,
                'strength' => $str ?: null,
                'pack_size' => $pack ?: null,
                'requires_prescription' => $rx,
                'price' => $price,
                'sale_price' => $sale,
                'is_featured' => $sale !== null || $i % 7 === 0,
            ]);

            // المخزون في كل فرع (بعضه قليل علشان يظهر في تنبيه المخزون)
            foreach ($branchIds as $branchId) {
                $product->branches()->attach($branchId, [
                    'quantity' => fake()->boolean(15) ? fake()->numberBetween(0, 8) : fake()->numberBetween(15, 200),
                    'low_stock_threshold' => 10,
                    // أغلبها صلاحية بعيدة، وشوية قريبة أو منتهية علشان التنبيهات تبان في الديمو
                    'expiry_date' => match (true) {
                        fake()->boolean(4) => now()->subDays(fake()->numberBetween(1, 20))->toDateString(),
                        fake()->boolean(10) => now()->addDays(fake()->numberBetween(5, 55))->toDateString(),
                        default => now()->addMonths(fake()->numberBetween(4, 36))->startOfMonth(),
                    },
                ]);
            }
        }
    }
}
