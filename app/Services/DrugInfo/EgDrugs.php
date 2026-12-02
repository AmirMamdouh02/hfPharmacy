<?php

namespace App\Services\DrugInfo;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * دليل الأدوية المصري (Egyptian Drug Database): أكتر من 27 ألف دوا متسجّل في مصر
 * بالاسم العربي والإنجليزي والمادة الفعالة والشركة والسعر الرسمي والباركود والاستخدامات بالعربي.
 *
 * API مجاني (60 طلب في الدقيقة لكل IP):  https://eg-drugs-api.mahmoudfalous.workers.dev
 * البيانات رخصتها CC BY 4.0: مسموح تجاري بشرط ذكر المصدر (ATTRIBUTION).
 *
 * علشان صفحات المتجر ما تعتمدش على API خارجي، بيانات الدوا المربوط بتتخزن مع المنتج (eg_data)
 * وبتتحدّث كل يوم بأمر drugs:sync-eg.
 */
class EgDrugs
{
    public const ATTRIBUTION = 'Egyptian Drug Database (eg-drugs) by Mahmoud Mohamed';

    public const SOURCE_URL = 'https://github.com/mahmoudfalous/eg-drugs';

    public function base(): string
    {
        return rtrim((string) config('services.eg_drugs.url'), '/');
    }

    /**
     * بحث بالاسم (عربي أو إنجليزي) أو المادة الفعالة أو الباركود.
     *
     * @return array<int, array>|null  null = الخدمة مش متاحة دلوقتي
     */
    public function search(string $q, int $limit = 10): ?array
    {
        $q = trim(preg_replace('/\s+/u', ' ', $q));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $limit = max(1, min(30, $limit));

        $key = 'egdrugs:s:'.md5(Str::lower($q).'|'.$limit);
        if (($hit = Cache::get($key)) !== null) {
            return $hit;
        }

        $results = [];
        // الباركود: بنجيب الدوا بالباركود الأول وبعدين نكمّل بالبحث العادي
        if (preg_match('/^\d{8,14}$/', $q)) {
            $byCode = $this->get('/v1/barcode/'.$q);
            if ($byCode === null) {
                return null;
            }
            if (! empty($byCode['id'])) {
                $results[] = self::normalize($byCode);
            }
        }

        $data = $this->get('/v1/search', ['q' => $q, 'limit' => $limit]);
        if ($data === null) {
            return $results ?: null;
        }
        foreach ($data['results'] ?? [] as $row) {
            if (! empty($row['id']) && ! collect($results)->contains('id', (int) $row['id'])) {
                $results[] = self::normalize($row);
            }
        }
        $results = array_slice($results, 0, $limit);

        Cache::put($key, $results, now()->addDay());

        return $results;
    }

    /** دوا واحد بالرقم (null = مش موجود أو الخدمة واقفة) */
    public function find(int $id, bool $fresh = false): ?array
    {
        $key = 'egdrugs:d:'.$id;
        if (! $fresh && ($hit = Cache::get($key)) !== null) {
            return $hit ?: null;
        }

        $row = $this->get('/v1/drugs/'.$id);
        if ($row === null) {
            return null;
        }
        $drug = ! empty($row['id']) ? self::normalize($row) : [];
        Cache::put($key, $drug, now()->addDay());

        return $drug ?: null;
    }

    /** ربط منتج بدوا من الدليل وتخزين نسخة من بياناته. بيرجّع false لو ما قدرناش نجيب الدوا. */
    public function link(Product $product, int $id): bool
    {
        $drug = $this->find($id);
        if (! $drug) {
            return false;
        }
        $product->forceFill(['eg_drug_id' => $id] + self::snapshot($drug))->saveQuietly();

        return true;
    }

    public function unlink(Product $product): void
    {
        $product->forceFill(['eg_drug_id' => null, 'eg_data' => null, 'eg_synced_at' => null, 'official_price' => null, 'eg_hash' => null])->saveQuietly();
    }

    /** الأعمدة اللي بتتخزن مع المنتج من بيانات الدليل */
    public static function snapshot(array $drug): array
    {
        return ['eg_data' => $drug, 'official_price' => $drug['price'], 'eg_hash' => self::hash($drug), 'eg_synced_at' => now()];
    }

    public static function hash(array $drug): string
    {
        return md5(json_encode($drug, JSON_UNESCAPED_UNICODE));
    }

    /** تحديث بيانات منتج مربوط (السعر الرسمي بيتغيّر). */
    public function refresh(Product $product): bool
    {
        if (! $product->eg_drug_id) {
            return false;
        }
        $drug = $this->find($product->eg_drug_id, fresh: true);
        if (! $drug) {
            return false;
        }
        $product->forceFill(self::snapshot($drug))->saveQuietly();

        return true;
    }

    // ===================== تحويل البيانات =====================

    public static function normalize(array $r): array
    {
        $num = fn ($v) => is_numeric($v = trim((string) $v)) && (float) $v > 0 ? round((float) $v, 2) : null;
        $company = trim((string) ($r['company'] ?? ''));

        return [
            'id' => (int) $r['id'],
            'name' => trim((string) ($r['name'] ?? '')),
            'arabic' => trim((string) ($r['arabic'] ?? '')),
            'active' => trim((string) ($r['active'] ?? '')),
            'company' => $company,
            'price' => $num($r['price'] ?? null),
            'old_price' => $num($r['oldprice'] ?? null),
            // باركودات الدليل فيها تكرار، فبناخد الصحيح بس
            'barcode' => ($r['barcode_valid'] ?? '0') === '1' ? trim((string) ($r['barcode'] ?? '')) ?: null : null,
            'units' => trim((string) ($r['units'] ?? '')),
            'category' => trim((string) ($r['description'] ?? '')),
            'uses' => trim((string) ($r['uses'] ?? '')),
        ];
    }

    /**
     * البيانات اللي بتتملى في فورم المنتج من دوا في الدليل.
     */
    public static function formFill(array $d): array
    {
        $name = (string) $d['name'];

        return array_filter([
            'eg_drug_id' => $d['id'],
            'name_en' => self::titleName($name),
            'name_ar' => $d['arabic'],
            'active_ingredient' => self::activeIngredient($d['active']),
            'dosage_form' => self::dosageForm($name),
            'strength' => self::strength($name),
            'pack_size' => self::packSize($name),
            'price' => $d['price'],
            'barcode' => $d['barcode'],
            'brand_id' => self::brandId($d['company']),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** الاستخدامات كنقط (الدليل بيكتبها "1- ... 2- ...") */
    public static function usesList(?string $uses): array
    {
        $uses = trim((string) $uses);
        if ($uses === '') {
            return [];
        }
        $parts = preg_split('/(?:^|\s)\d{1,2}\s*[-\.)]\s+/u', $uses, -1, PREG_SPLIT_NO_EMPTY);
        $parts = array_values(array_filter(array_map(fn ($p) => trim($p, " \t\n\r.،"), $parts)));

        return count($parts) > 1 ? $parts : [rtrim($uses, '.')];
    }

    public static function titleName(string $name): string
    {
        $keepLower = ['mg', 'mcg', 'ml', 'gm', 'g', 'iu', 'f.c.', 'f.c', 'tabs', 'tab', 'caps', 'cap', 'amp', 'amps', 'vial', 'vials', 'susp', 'supp'];

        return collect(preg_split('/\s+/', trim($name)))
            ->map(fn ($w) => preg_match('/^[a-z][a-z0-9\-]*$/', $w) && ! in_array($w, $keepLower, true) ? Str::ucfirst($w) : $w)
            ->implode(' ');
    }

    /** "caffeine+paracetamol(acetaminophen)" → "Caffeine + Paracetamol" */
    public static function activeIngredient(string $active): ?string
    {
        $parts = collect(explode('+', $active))
            ->map(fn ($p) => trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $p)))
            ->filter()
            ->map(fn ($p) => Str::title($p));

        return $parts->isEmpty() ? null : Str::limit($parts->implode(' + '), 250, '');
    }

    public static function dosageForm(string $name): ?string
    {
        $n = ' '.Str::lower($name).' ';
        $map = [
            'Suspension' => 'susp|suspension',
            'Syrup' => 'syrup|syr',
            'Drops' => 'drops?|drop',
            'Injection' => 'inj|injection|amp|amps|ampoules?|vials?|pre-?filled|pens?|solostar|flexpen',
            'Cream' => 'cream|crm',
            'Gel' => 'gel',
            'Ointment' => 'oint|ointment',
            'Spray' => 'spray|inhaler|nasal spray',
            'Powder' => 'powder|sachets?|sach|granules',
            'Capsules' => 'caps?|capsules?|softgels?',
            'Tablets' => 'tabs?|tablets?|f\.?c\.?tabs?|eff',
        ];
        foreach ($map as $form => $re) {
            if (preg_match('/(?<![a-z])('.$re.')(?![a-z])/u', $n)) {
                return $form;
            }
        }

        return null;
    }

    /** "500 mg" → "500mg"، "120mg/5ml" → "120mg/5ml" */
    public static function strength(string $name): ?string
    {
        if (preg_match('/(\d+(?:\.\d+)?)\s*(mg|mcg|µg|i\.?u\.?|%)(?:\s*\/\s*(\d+(?:\.\d+)?)?\s*(ml|gm|g))?(?![a-z])/iu', $name, $m)) {
            $s = $m[1].str_replace('.', '', Str::lower($m[2]));
            if ($s !== $m[1] && str_ends_with($s, 'iu')) {
                $s = $m[1].' IU';
            }
            if (! empty($m[4])) {
                $s .= '/'.($m[3] ?? '').Str::lower($m[4]);
            }

            return $s;
        }
        // "augmentin 1 gm 14 tabs": الجرامات في الأقراص/الكبسولات تركيز مش وزن عبوة
        if (in_array(self::dosageForm($name), ['Tablets', 'Capsules', 'Powder'], true)
            && preg_match('/(?<![\d.])(\d+(?:\.\d+)?)\s*(gm|g)(?![a-z])/iu', $name, $m)) {
            return $m[1].'g';
        }

        return null;
    }

    /** "24 f.c.tabs" → "24 Tablets"، "100 ml" → "100 ml" */
    public static function packSize(string $name): ?string
    {
        $n = Str::lower($name);
        $units = [
            'Tablets' => '(?:f\.?\s?c\.?\s?)?(?:tabs?|tablets?)',
            'Capsules' => 'caps?|capsules?|softgels?',
            'Sachets' => 'sachets?|sach',
            'Ampoules' => 'amps?|ampoules?',
            'Vials' => 'vials?',
            'Pens' => 'pens?',
            'Suppositories' => 'supp|suppositor(?:y|ies)',
        ];
        foreach ($units as $label => $re) {
            if (preg_match('/(\d+)\s*(?:'.$re.')(?![a-z])/u', $n, $m)) {
                return $m[1].' '.$label;
            }
        }
        // آخر حجم/وزن في الاسم (مش جزء من التركيز زي 5ml في 120mg/5ml)
        if (preg_match_all('/(?<![\/\d.])(\d+(?:\.\d+)?)\s*(ml|gm|g)(?![a-z])/u', $n, $all, PREG_SET_ORDER)) {
            $last = end($all);

            return $last[1].' '.($last[2] === 'g' ? 'gm' : $last[2]);
        }

        return null;
    }

    /** الشركة → ماركة موجودة عندنا (لو الاسم متطابق) */
    public static function brandId(string $company): ?int
    {
        $names = collect(explode('>', Str::lower($company)))->map(fn ($c) => trim($c))->filter()->reverse();
        if ($names->isEmpty()) {
            return null;
        }
        $brands = Brand::where('is_active', true)->get(['id', 'name_en', 'name_ar']);
        foreach ($names as $name) {
            $hit = $brands->first(fn ($b) => in_array($name, [Str::lower($b->name_en), Str::lower((string) $b->name_ar)], true));
            if ($hit) {
                return $hit->id;
            }
        }

        return null;
    }

    // ===================== HTTP =====================

    /** null = الخدمة واقفة/الحد اتعدّى. [] = مش موجود (404). */
    private function get(string $path, array $query = []): ?array
    {
        try {
            $res = Http::timeout(8)->connectTimeout(4)->acceptJson()
                ->withUserAgent('HF-Pharmacy/1.0')
                ->get($this->base().$path, $query);
        } catch (\Throwable $e) {
            Log::warning('EgDrugs request failed', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }

        if ($res->status() === 404) {
            return [];
        }
        if (! $res->successful()) {
            Log::warning('EgDrugs bad response', ['path' => $path, 'status' => $res->status()]);

            return null;
        }

        return (array) $res->json();
    }
}
