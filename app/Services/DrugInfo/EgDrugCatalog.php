<?php

namespace App\Services\DrugInfo;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * استيراد دليل الأدوية المصري كله (+27 ألف صنف) كمنتجات في المتجر، وتحديثه كل يوم.
 *
 * بنستخدم ملف الداتا الكامل (CSV) مش الـ API: الـ API حدّه 60 طلب في الدقيقة (يعني 7 ساعات ونص للكل)،
 * والملف نفس البيانات ومن نفس المصدر (CC BY 4.0) وبيتحدّث باستمرار.
 *
 * - المنتجات الجديدة بتتضاف بالسعر الرسمي ومن غير مخزون (العميل يقدر يطلب "بلّغني لما يتوفر").
 * - التحديث بيلمس المنتجات اللي بياناتها في الدليل اتغيّرت بس.
 * - لو سعرنا كان زي الرسمي القديم بيتغيّر للرسمي الجديد؛ لو الأدمن غيّره بإيده بيفضل زي ما هو.
 */
class EgDrugCatalog
{
    public const CSV_URL = 'https://raw.githubusercontent.com/mahmoudfalous/eg-drugs/main/data/eg_drugs.csv';

    private const CHUNK = 500;

    /** أقسام بتتعمل لو مش موجودة (تحت قسم الأدوية) */
    public const EXTRA_CATEGORIES = [
        'nervous-system' => ['المخ والأعصاب والنفسية', 'Brain, Nerves & Mental Health'],
        'eye-ear' => ['العين والأذن', 'Eye & Ear'],
        'other-medicines' => ['أدوية أخرى', 'Other Medicines'],
    ];

    /** تصنيف الدليل → قسم عندنا (أول قاعدة تنطبق) */
    private const CATEGORY_RULES = [
        'baby-milk' => 'infant formula|baby milk|infant milk|growing.up milk',
        'diapers' => 'diaper',
        'sunscreen' => 'sun ?block|sunscreen|sun screen|spf',
        'moisturizers' => 'moistur|emollient',
        'cleansers' => 'cleans|face wash|facial wash|skin wash|soap',
        'personal-care' => 'hair|shampoo|oral care|mouth ?wash|tooth|vaginal wash|vaginal care|intimate|deodorant|antiperspirant|lice|shaving',
        'skincare' => 'skin care|whitening|anti-acne|acne|scar|anti-aging|anti-wrinkle|cosmetic|soothing topical|healing topical|lightening',
        'vitamins' => 'vitamin|supplement|iron|calcium|omega|antioxidant|tonic|zinc|magnesium|weight loss|probiotic|herbal|collagen|amino acid|royal jelly|appetite',
        'antibiotics' => 'antibiotic|penicillin|cephalosporin|quinolone|macrolide|aminoglycoside|tetracycline|sulfonamide|carbapenem|antibacterial|glycopeptide|lincosamide',
        'cold-flu' => 'cold|cough|mucolytic|expectorant|antitussive|antihistamine|antiallergy|anti-allergy|decongestant|nasal',
        'pain-relief' => 'nsaid|analgesic|antipyretic|anti-rheumatic|osteoarthritis|migraine|muscle relaxant|massage|gout|anti-inflammatory|opioid',
        'chronic' => 'antihypertensive|anti-?diabetic|insulin|statin|antihyperlipidemic|anti-ischemic|anticoagulant|antiplatelet|beta.?blocker|diuretic|thyroid|cardiac|anti-?anginal|antiarrhythmic|heart failure|vasodilator|calcium channel',
        'digestive' => 'peptic|proton pump|antacid|laxative|antiemetic|antidiarr|antispasmodic|liver|hepat|hemorrhoid|haemorrhoid|carminative|digestive|bowel|flatulen|h2 blocker|gastro|colon',
        'nervous-system' => 'psychiatric|antipsychotic|antidepressant|anti-?epileptic|anticonvulsant|antiparkinson|hypnotic|sedative|anxiolytic|nootropic|alzheimer|dementia|neuropath|nerve|cns stimulant|adhd',
        'eye-ear' => 'ophthalm|antiglaucoma|glaucoma|\beye|\bear\b|otic|mydriatic|artificial tears',
        'mother-baby' => 'baby|infant|teether|nipple|breast',
        'devices' => 'device|syringe|bandage|glucometer|test strip|thermometer|condom|plaster|gauze',
    ];

    /** تصنيفات غالباً بروشتة (تخمين مبدئي، الصيدلي يراجعه من صفحة المنتج) */
    private const RX_RULE = 'antibiotic|penicillin|cephalosporin|quinolone|macrolide|aminoglycoside|tetracycline|carbapenem|antibacterial|psychiatric|antipsychotic|antidepressant|anti-?epileptic|anticonvulsant|hypnotic|sedative|anxiolytic|antineoplastic|immunosuppress|antiviral|insulin|anti-?diabetic|antihypertensive|statin|antihyperlipidemic|anticoagulant|antiarrhythmic|glucocorticoid|corticosteroid|hormone|contracepti|opioid|narcotic|antiglaucoma|antiparkinson|thyroid|cytotoxic|interferon|vaccine';

    public static function categorySlug(string $class, string $name): string
    {
        $c = Str::lower(trim($class));
        $n = Str::lower($name);
        if ($c !== '') {
            foreach (self::CATEGORY_RULES as $slug => $re) {
                if (preg_match('/'.$re.'/u', $c)) {
                    return $slug;
                }
            }

            return 'other-medicines';
        }

        // من غير تصنيف: بنخمّن من الاسم
        return match (true) {
            (bool) preg_match('/shampoo|hair|tooth|mouth ?wash|deodorant/u', $n) => 'personal-care',
            (bool) preg_match('/\bspf|sun ?block|sunscreen/u', $n) => 'sunscreen',
            (bool) preg_match('/diaper/u', $n) => 'diapers',
            (bool) preg_match('/\b(cream|lotion|serum|wash|soap|cleanser)\b/u', $n) => 'skincare',
            default => 'other-medicines',
        };
    }

    public static function needsPrescription(string $class): bool
    {
        return (bool) preg_match('/'.self::RX_RULE.'/u', Str::lower($class));
    }

    /** مكان ملف الداتا (الاختبارات بتغيّره علشان ما تكتبش فوق الملف الحقيقي) */
    public static function dir(): string
    {
        return config('services.eg_drugs.dir') ?: storage_path('app/eg-drugs');
    }

    /** بينزّل أحدث نسخة من الملف. بيرجّع المسار أو null لو التنزيل فشل. */
    public function download(): ?string
    {
        $dir = self::dir();
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $tmp = $dir.'/eg_drugs.download';
        $path = $dir.'/eg_drugs.csv';

        try {
            $res = Http::timeout(180)->connectTimeout(15)->withUserAgent('HF-Pharmacy/1.0')->sink($tmp)->get(config('services.eg_drugs.csv_url', self::CSV_URL));
        } catch (\Throwable $e) {
            Log::warning('EgDrugCatalog download failed', ['error' => $e->getMessage()]);
            @unlink($tmp);

            return null;
        }
        // لازم يكون CSV بالعناوين الصح ومش صفحة خطأ
        $head = $res->successful() ? (string) file_get_contents($tmp, false, null, 0, 200) : '';
        if (! str_contains($head, 'id,name,arabic,active') || filesize($tmp) < 1_000) {
            Log::warning('EgDrugCatalog download invalid', ['status' => $res->status()]);
            @unlink($tmp);

            return null;
        }
        rename($tmp, $path);

        return $path;
    }

    /**
     * @return array{created:int, updated:int, repriced:int, unchanged:int, skipped:int}
     */
    public function import(string $csv, bool $create = true, int $limit = 0, ?callable $progress = null): array
    {
        @set_time_limit(900);
        $stats = ['created' => 0, 'updated' => 0, 'repriced' => 0, 'unchanged' => 0, 'skipped' => 0];

        $categories = $this->categories();
        $brands = Brand::get(['id', 'name_en', 'name_ar'])
            ->flatMap(fn ($b) => [Str::lower($b->name_en) => $b->id, Str::lower((string) $b->name_ar) => $b->id])
            ->filter(fn ($id, $k) => $k !== '')->all();

        // المنتجات المربوطة بالفعل (منها المحذوفة علشان ما نرجّعهاش تاني)
        $existing = [];
        DB::table('products')->whereNotNull('eg_drug_id')
            ->select(['id', 'eg_drug_id', 'price', 'official_price', 'eg_hash'])
            ->orderBy('id')->chunk(5000, function ($rows) use (&$existing) {
                foreach ($rows as $r) {
                    $existing[$r->eg_drug_id] = $r;
                }
            });
        $slugs = array_flip(DB::table('products')->pluck('slug')->all());
        $skus = array_flip(DB::table('products')->whereNotNull('sku')->pluck('sku')->all());

        $handle = fopen($csv, 'r');
        $header = fgetcsv($handle, escape: '\\');
        $header[0] = preg_replace('/^\x{FEFF}/u', '', (string) $header[0]);
        $batch = $added = [];
        $seen = 0;
        $now = now();

        while (($line = fgetcsv($handle, escape: '\\')) !== false) {
            if (count($line) !== count($header)) {
                $stats['skipped']++;

                continue;
            }
            $row = array_combine($header, $line);
            if (empty($row['id']) || ! is_numeric($row['id'])) {
                $stats['skipped']++;

                continue;
            }
            $drug = EgDrugs::normalize($row);
            $hash = EgDrugs::hash($drug);

            // متكرر في الملف: أول ظهور بس هو اللي بيتحسب
            if (isset($added[$drug['id']])) {
                $stats['skipped']++;

                continue;
            }
            $added[$drug['id']] = true;

            // ===== موجود: تحديث لو اتغيّر =====
            if (isset($existing[$drug['id']])) {
                $p = $existing[$drug['id']];
                if ($p->eg_hash === $hash) {
                    $stats['unchanged']++;
                } else {
                    $update = [
                        'eg_data' => json_encode($drug, JSON_UNESCAPED_UNICODE), 'eg_hash' => $hash,
                        'official_price' => $drug['price'], 'eg_synced_at' => $now, 'updated_at' => $now,
                    ];
                    // سعرنا كان ماشي مع الرسمي → يتغيّر معاه
                    if ($drug['price'] && $p->official_price !== null && abs((float) $p->price - (float) $p->official_price) < 0.01
                        && abs((float) $p->official_price - $drug['price']) >= 0.01) {
                        $update['price'] = $drug['price'];
                        $stats['repriced']++;
                    }
                    DB::table('products')->where('id', $p->id)->update($update);
                    $stats['updated']++;
                }
            } elseif ($create) {
                // ===== جديد =====
                if (! $drug['price'] || ($drug['name'] === '' && $drug['arabic'] === '')) {
                    $stats['skipped']++;

                    continue;
                }
                $batch[] = $this->newProduct($drug, $hash, $categories, $brands, $slugs, $skus, $now);
                if (count($batch) >= self::CHUNK) {
                    $stats['created'] += $this->insert($batch);
                    $batch = [];
                    $progress && $progress($stats);
                }
            }

            if ($limit && ++$seen >= $limit) {
                break;
            }
        }
        fclose($handle);
        $stats['created'] += $this->insert($batch);

        return $stats;
    }

    private function newProduct(array $d, string $hash, array $categories, array $brands, array &$slugs, array &$skus, $now): array
    {
        $nameEn = Str::limit(EgDrugs::titleName($d['name'] ?: $d['arabic']), 250, '');
        $nameAr = Str::limit($d['arabic'] ?: $nameEn, 250, '');

        $slug = Str::limit(Str::slug($d['name']) ?: 'drug', 200, '');
        if (isset($slugs[$slug])) {
            $slug .= '-'.$d['id'];
        }
        $slugs[$slug] = true;

        $sku = 'EG-'.$d['id'];
        if (isset($skus[$sku])) {
            $sku .= '-'.Str::lower(Str::random(4));
        }
        $skus[$sku] = true;

        $brandId = null;
        foreach (array_reverse(array_map('trim', explode('>', Str::lower($d['company'])))) as $company) {
            if ($company !== '' && isset($brands[$company])) {
                $brandId = $brands[$company];
                break;
            }
        }

        return [
            'category_id' => $categories[self::categorySlug($d['category'], $d['name'])],
            'brand_id' => $brandId,
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'slug' => $slug,
            'sku' => $sku,
            'barcode' => $d['barcode'],
            'active_ingredient' => EgDrugs::activeIngredient($d['active']),
            'dosage_form' => EgDrugs::dosageForm($d['name']),
            'strength' => Str::limit((string) EgDrugs::strength($d['name']), 100, '') ?: null,
            'pack_size' => Str::limit((string) EgDrugs::packSize($d['name']), 100, '') ?: null,
            'requires_prescription' => self::needsPrescription($d['category']),
            'price' => $d['price'],
            'is_active' => true,
            'is_featured' => false,
            'eg_drug_id' => $d['id'],
            'eg_data' => json_encode($d, JSON_UNESCAPED_UNICODE),
            'eg_hash' => $hash,
            'official_price' => $d['price'],
            'eg_synced_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function insert(array $rows): int
    {
        if ($rows) {
            DB::table('products')->insert($rows);
        }

        return count($rows);
    }

    /** slug القسم → id (وبيعمل الأقسام الناقصة تحت "الأدوية") */
    private function categories(): array
    {
        $medicines = Category::firstOrCreate(['slug' => 'medicines'], ['name_ar' => 'الأدوية', 'name_en' => 'Medicines', 'is_active' => true]);
        foreach (self::EXTRA_CATEGORIES as $slug => [$ar, $en]) {
            Category::firstOrCreate(['slug' => $slug], [
                'name_ar' => $ar, 'name_en' => $en, 'parent_id' => $medicines->id, 'is_active' => true,
                'sort_order' => (int) Category::where('parent_id', $medicines->id)->max('sort_order') + 1,
            ]);
        }

        $map = Category::pluck('id', 'slug')->all();
        $needed = array_unique(array_merge(array_keys(self::CATEGORY_RULES), ['skincare', 'other-medicines']));
        foreach ($needed as $slug) {
            // قسم اتمسح أو اتغيّر اسمه: يروح على "أدوية أخرى"
            $map[$slug] ??= $map['other-medicines'];
        }

        return $map;
    }
}
