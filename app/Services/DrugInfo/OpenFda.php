<?php

namespace App\Services\DrugInfo;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * نشرة الدوا من openFDA (مجاني، بيانات حكومية أمريكية):
 * https://open.fda.gov/apis/drug/label/
 *
 * بندوّر بالمادة الفعالة (بعد تحويل الاسم الدولي للاسم الأمريكي: Paracetamol → Acetaminophen)
 * ونفضّل النشرة اللي بنفس طريقة الاستخدام (أقراص = ORAL، نقط عين = OPHTHALMIC…).
 * النتايج بتتخزن 30 يوم علشان السرعة ومانعدّيش حدود الـ API.
 */
class OpenFda
{
    public const ENDPOINT = 'https://api.fda.gov/drug/label.json';

    private const CACHE_VERSION = 'v6';

    /** الاسم الدولي/المصري → الاسم في FDA */
    public const ALIASES = [
        'paracetamol' => 'acetaminophen',
        'acetylsalicylic acid' => 'aspirin',
        'clavulanic acid' => 'clavulanate',
        'salbutamol' => 'albuterol',
        'adrenaline' => 'epinephrine',
        'noradrenaline' => 'norepinephrine',
        'glibenclamide' => 'glyburide',
        'frusemide' => 'furosemide',
        'lignocaine' => 'lidocaine',
        'hyoscine butylbromide' => 'scopolamine',
        'hyoscine' => 'scopolamine',
        'paracetamol caffeine' => 'acetaminophen',
        'human insulin' => 'insulin human',
        'cholecalciferol' => 'cholecalciferol',
        'mesalazine' => 'mesalamine',
        'ciclosporin' => 'cyclosporine',
        'rifampicin' => 'rifampin',
        'levothyroxine sodium' => 'levothyroxine',
        'domperidone' => 'domperidone',
    ];

    /** مجموعات دوائية بتتذكر في النشرات بالاسم العام (NSAIDs…) */
    public const CLASSES = [
        'aspirin' => ['nsaid', 'nsaids', 'salicylate', 'salicylates', 'antiplatelet'],
        'ibuprofen' => ['nsaid', 'nsaids'],
        'ketoprofen' => ['nsaid', 'nsaids'],
        'diclofenac' => ['nsaid', 'nsaids'],
        'naproxen' => ['nsaid', 'nsaids'],
        'ciprofloxacin' => ['quinolone', 'quinolones', 'fluoroquinolone', 'fluoroquinolones'],
        'levofloxacin' => ['quinolone', 'quinolones', 'fluoroquinolone', 'fluoroquinolones'],
        'bisoprolol' => ['beta-blocker', 'beta-blockers', 'beta blocker', 'beta blockers', 'beta-adrenergic blocking'],
        'metformin' => ['antidiabetic', 'hypoglycemic', 'blood glucose lowering'],
        'insulin human' => ['insulin', 'antidiabetic', 'hypoglycemic'],
        'insulin glargine' => ['insulin', 'antidiabetic', 'hypoglycemic'],
        'esomeprazole' => ['proton pump inhibitor', 'proton pump inhibitors', 'ppi', 'ppis'],
        'omeprazole' => ['proton pump inhibitor', 'proton pump inhibitors', 'ppi', 'ppis'],
        'pseudoephedrine' => ['sympathomimetic', 'sympathomimetics', 'decongestant', 'decongestants'],
        'xylometazoline' => ['sympathomimetic', 'decongestant'],
        'azithromycin' => ['macrolide', 'macrolides'],
        'amoxicillin' => ['penicillin', 'penicillins'],
        'warfarin' => ['anticoagulant', 'anticoagulants', 'coumarin'],
        'iron' => ['iron', 'iron supplements', 'ferrous'],
        'sodium alginate' => ['antacid', 'antacids'],
    ];

    /** كلمات الأكل والمشروبات (تفاعل الدوا مع الأكل) */
    private const FOOD_WORDS = 'food|foods|meal|meals|empty stomach|alcohol|alcoholic|grapefruit|milk|dairy|calcium-fortified|juice|caffeine|coffee|tea|high-fat|fatty';

    /** شكل الدوا عندنا → طريقة الاستخدام في FDA */
    public static function routeFor(?string $form): ?string
    {
        $f = ' '.Str::lower((string) $form).' ';
        $has = fn (array $words) => (bool) preg_match('/(?<![a-z])('.implode('|', array_map('preg_quote', $words)).')/u', $f);

        return match (true) {
            trim($f) === '' => null,
            $has(['eye', 'ophthalm', 'عين']) => 'OPHTHALMIC',
            $has(['ear', 'otic', 'أذن', 'اذن']) => 'OTIC',
            $has(['nasal', 'nose', 'أنف', 'انف']) => 'NASAL',
            $has(['inhal', 'استنشاق']) => 'RESPIRATORY (INHALATION)',
            $has(['inject', 'pen', 'vial', 'ampoule', 'حقن', 'قلم', 'أمبول']) => 'SUBCUTANEOUS',
            $has(['suppos', 'لبوس']) => 'RECTAL',
            $has(['tablet', 'capsule', 'caplet', 'syrup', 'suspension', 'softgel', 'sachet', 'effervescent', 'oral', 'drops', 'أقراص', 'كبسول', 'شراب', 'معلق', 'فوار', 'أكياس']) => 'ORAL',
            $has(['cream', 'ointment', 'gel', 'lotion', 'serum', 'كريم', 'مرهم', 'جل', 'لوشن']) => 'TOPICAL',
            default => null,
        };
    }

    /**
     * المواد الفعالة بأسماء FDA. "Amoxicillin + Clavulanic acid" → ['amoxicillin', 'clavulanate']
     * المنتج ممكن يكون عنده اسم مخصوص للبحث (fda_query)، و "-" يعني مفيش نشرة.
     */
    public static function ingredients(Product $product): array
    {
        $raw = trim((string) ($product->fda_query ?: $product->active_ingredient));
        if ($raw === '' || $raw === '-' || ! preg_match('/[a-z]/i', $raw)) {
            return [];
        }

        $parts = collect(preg_split('/\s*(?:\+|,|\/|&|\band\b|\bwith\b)\s*/i', $raw))
            ->map(fn ($p) => Str::lower(trim(preg_replace('/\s+/', ' ', $p))))
            ->filter(fn ($p) => mb_strlen($p) >= 3);

        // تركيبات عامة (فيتامينات/معادن) مالهاش نشرة دوا محددة
        if ($parts->contains(fn ($p) => in_array($p, ['vitamins', 'multivitamins', 'multivitamin', 'minerals', 'test'], true))) {
            return [];
        }

        return $parts
            ->map(fn ($p) => self::ALIASES[$p] ?? $p)
            ->unique()->values()->all();
    }

    /** الكلمات اللي ممكن تتذكر بيها المادة دي في نشرة دوا تاني */
    public static function mentionTerms(string $ingredient): array
    {
        $terms = [$ingredient];
        if ($intl = array_search($ingredient, self::ALIASES, true)) {
            $terms[] = $intl;
        }

        return array_values(array_unique([...$terms, ...(self::CLASSES[$ingredient] ?? [])]));
    }

    /**
     * النشرة المختصرة لمنتج (أو null لو مالهاش نشرة/الـ API مش متاح).
     *
     * @return array{title: string, generic: string, route: ?string, rx: bool, updated: ?string, sections: array<string, array<int, string>>, food: array<int, string>, interactions_text: string, url: string}|null
     */
    public function forProduct(Product $product): ?array
    {
        $ingredients = self::ingredients($product);
        if (! $ingredients) {
            return null;
        }

        return $this->label($ingredients, self::routeFor($product->dosage_form));
    }

    public function label(array $ingredients, ?string $route): ?array
    {
        $key = 'openfda:'.self::CACHE_VERSION.':'.md5(implode('+', $ingredients).'|'.$route);

        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached === 'none' ? null : $cached;
        }

        [$result, $ttl] = $this->fetchBest($ingredients, $route);
        Cache::put($key, $result ?? 'none', $ttl);

        return $result;
    }

    /**
     * بيدوّر على نشرة لنفس المواد الفعالة بالظبط (مش دوا مركّب فيه مواد زيادة)
     * وبنفس طريقة الاستخدام لو معروفة.
     */
    private function fetchBest(array $ingredients, ?string $route): array
    {
        $all = implode(' AND ', array_map(fn ($i) => 'openfda.substance_name:"'.$this->escape($i).'"', $ingredients));
        $routeQ = $route ? ' AND openfda.route:"'.$route.'"' : '';

        foreach (["($all)$routeQ AND _exists_:drug_interactions", "($all)$routeQ"] as $search) {
            $results = $this->request($search);
            if ($results === false) {
                return [null, now()->addHour()]; // الـ API واقع: نجرب تاني بعد ساعة
            }
            foreach ($results ?? [] as $r) {
                if ($this->sameIngredients($r, $ingredients)) {
                    return [$this->parse($r, $ingredients), now()->addDays(30)];
                }
            }
        }

        return [null, now()->addDays(7)];
    }

    /** نفس عدد المواد، وكل مادة عندنا موجودة في النشرة (Bisoprolol = BISOPROLOL FUMARATE) */
    private function sameIngredients(array $r, array $ingredients): bool
    {
        // أدوية الهوميوباثي مش نشرات علاجية
        $about = Str::lower(json_encode([$r['indications_and_usage'] ?? '', $r['purpose'] ?? '', $r['spl_product_data_elements'] ?? '', $r['package_label_principal_display_panel'] ?? '']));
        if (Str::contains($about, 'homeopathic')) {
            return false;
        }

        $subs = collect($r['openfda']['substance_name'] ?? [])->map(fn ($s) => Str::lower($s))->unique()->values();
        if ($subs->count() !== count($ingredients)) {
            return false;
        }

        return collect($ingredients)->every(fn ($i) => $subs->contains(fn ($s) => $s === $i || Str::startsWith($s, $i.' ') || Str::contains($s, ' '.$i)));
    }

    /** @return array|null|false  النتايج، null = مفيش، false = خطأ */
    private function request(string $search): array|null|false
    {
        try {
            $response = Http::timeout(8)->acceptJson()->retry(1, 300, throw: false)->get(self::ENDPOINT, array_filter([
                'search' => $search,
                'limit' => 50,
                'api_key' => config('services.openfda.key'),
            ]));
        } catch (\Throwable $e) {
            Log::warning('openFDA request failed', ['error' => $e->getMessage()]);

            return false;
        }

        if ($response->status() === 404) {
            return null;
        }
        if (! $response->successful()) {
            Log::warning('openFDA error', ['status' => $response->status()]);

            return false;
        }

        return $response->json('results') ?: null;
    }

    private function escape(string $v): string
    {
        return str_replace(['"', '\\'], '', $v);
    }

    /** بيحوّل النشرة لأقسام قصيرة ونضيفة */
    private function parse(array $r, array $ingredients): array
    {
        $text = fn (string ...$fields) => collect($fields)
            ->map(fn ($f) => trim(implode("\n", (array) ($r[$f] ?? []))))
            ->filter()->implode("\n");

        $sections = [
            'usage' => $text('indications_and_usage', 'purpose'),
            'dosage' => $text('dosage_and_administration', 'directions'),
            'interactions' => $text('drug_interactions'),
            'ask' => $text('ask_doctor_or_pharmacist', 'ask_doctor'),
            'warnings' => $text('boxed_warning', 'warnings_and_cautions', 'warnings'),
            'contraindications' => $text('contraindications', 'do_not_use'),
            'pregnancy' => $text('pregnancy', 'pregnancy_or_breast_feeding'),
            'storage' => $text('storage_and_handling'),
        ];

        $all = implode("\n", array_filter($sections));
        $food = collect(self::sentences($all))
            ->filter(fn ($s) => mb_strlen($s) <= 300 && preg_match('/\b('.self::FOOD_WORDS.')\b/i', $s))
            ->reject(fn ($s) => preg_match('/\b(Food and Drug Administration|FDA)\b|\b(rabbits?|rats?|mice|animals?|embryo\w*|fetal)\b/i', $s))
            ->unique()->take(5)->values()->all();

        $openfda = $r['openfda'] ?? [];

        return [
            'title' => Str::title(Str::lower($openfda['brand_name'][0] ?? $openfda['generic_name'][0] ?? implode(' + ', $ingredients))),
            'generic' => Str::title(Str::lower($openfda['generic_name'][0] ?? implode(' + ', $ingredients))),
            'route' => $openfda['route'][0] ?? null,
            'rx' => ($openfda['product_type'][0] ?? '') === 'HUMAN PRESCRIPTION DRUG',
            'updated' => isset($r['effective_time']) ? substr($r['effective_time'], 0, 4).'-'.substr($r['effective_time'], 4, 2).'-'.substr($r['effective_time'], 6, 2) : null,
            'sections' => collect($sections)->map(fn ($t) => self::paragraphs($t))->filter()->all(),
            'food' => $food,
            // النص الكامل للتفاعلات (للبحث عن أدوية تانية في السلة)
            'interactions_text' => implode("\n", array_filter([$sections['interactions'], $sections['ask'], $sections['contraindications'], $sections['warnings']])),
            'url' => isset($r['set_id']) ? 'https://dailymed.nlm.nih.gov/dailymed/lookup.cfm?setid='.$r['set_id'] : 'https://open.fda.gov/apis/drug/label/',
        ];
    }

    /** نص النشرة → فقرات قصيرة (من غير أرقام الأقسام والعناوين المكررة) */
    public static function paragraphs(string $text, int $max = 6, int $maxChars = 900): array
    {
        $text = preg_replace('/^\s*\d+(\.\d+)*\s+(?:[A-Z&,()\-]+\s+)*[A-Z&,()\-]{2,}(?=\s)\s*/', '', trim($text)); // "7 DRUG INTERACTIONS"
        $text = preg_replace('/^(DOSAGE AND ADMINISTRATION|DRUG INTERACTIONS|Drug Interactions:|INDICATIONS (AND|&) USAGE|WARNINGS|CONTRAINDICATIONS|Directions|Uses|Warnings|Do not use|Ask a doctor or pharmacist before use if you are|Ask a doctor before use if you have)\s*:?\s*/i', '', $text);
        if ($text === '' || $text === null) {
            return [];
        }

        $parts = preg_split('/\n+|(?<=\.)\s+(?=\d+\.\d+\s+[A-Z])/', $text);

        return collect($parts)
            ->map(fn ($p) => trim(preg_replace('/\s+/', ' ', $p)))
            ->filter(fn ($p) => mb_strlen($p) > 2)
            ->map(fn ($p) => Str::limit($p, $maxChars))
            ->take($max)->values()->all();
    }

    public static function sentences(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+(?=[A-Z])|\n+/', preg_replace('/[ \t]+/', ' ', $text))), fn ($s) => mb_strlen($s) > 15 && mb_strlen($s) < 400));
    }
}
