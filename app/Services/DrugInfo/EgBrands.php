<?php

namespace App\Services\DrugInfo;

use App\Models\Brand;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * الماركات من شركات دليل الأدوية: صاحب كل منتج (مش الوكيل/المستورد) بيبقى ماركة،
 * وكل منتج من الدليل من غير ماركة بياخد ماركة شركته. ما بنغيّرش ماركة اختارها الأدمن.
 */
class EgBrands
{
    /** أسماء في الدليل لماركات موجودة عندنا بأسماء تانية (المفتاح بعد normalize) */
    public const ALIASES = [
        'glaxo smithkline' => 'gsk', 'glaxosmithkline' => 'gsk', 'gsk' => 'gsk', 'smithkline beecham' => 'gsk',
        'eva pharma' => 'eva', 'eva' => 'eva',
        'novo nordisk' => 'novo', 'novo' => 'novo',
        'la roche posay' => 'lrp',
        'sanofi aventis' => 'sanofi', 'sanofi' => 'sanofi',
        'vichy laboratories' => 'vichy', 'vichy' => 'vichy', 'cerave' => 'cerave', 'omron' => 'omron', 'centrum' => 'centrum', 'nestle' => 'nestle',
        'bayer' => 'bayer', 'bayer healthcare' => 'bayer', 'merck kgaa' => 'merck', 'merck' => 'merck', 'pharco' => 'pharco', 'amoun' => 'amoun',
    ];

    /** اختصارات بتتكتب كابيتال */
    private const ACRONYMS = [
        'gsk', 'mup', 'cid', 'egpi', 'eipico', 'sedico', 'adwia', 'fpi', 'msd', 't3a', 'egd', 'aug', 'epico', 'nodco',
        'abbvie' => 'AbbVie', 'ucb', 'mepaco', 'kemet', 'pfe', 'ipco', 'gpi', 'apc', 'acdima', 'b.braun' => 'B. Braun',
        'gmbh' => 'GmbH', 'kgaa' => 'KGaA', 's.a.s' => 'SAS', 's.a' => 'SA', 'spa' => 'SpA', 'inc' => 'Inc', 'ltd' => 'Ltd', 'llc' => 'LLC', 'sae' => 'SAE', 'usa' => 'USA', 'uk' => 'UK', 'ag' => 'AG',
    ];

    private const COUNTRIES = 'france|india|egypt|germany|usa|u\.s\.a|uk|italy|spain|switzerland|belgium|china|korea|turkey|jordan|uae|ksa|saudi arabia|austria|denmark|greece|poland|portugal|canada|japan|ireland|sweden|netherlands|holland|england|lebanon|syria|cyprus';

    private const UNKNOWN = ['', 'company', 'unknown', 'n/a', '-'];

    /**
     * صاحب الماركة في "الأول > التاني":
     * - التاني وكيل/مستورد (بيظهر كوكيل أكتر ما بيظهر لوحده أو كمصنّع) → الماركة الأول (Bioderma > Biotech Egypt)
     * - غير كده التاني صاحب الترخيص → الماركة التاني (Alexandria > GSK)
     * ومن غير اسم البلد في الآخر.
     */
    public static function maker(?string $company): string
    {
        $parts = array_values(array_filter(array_map('trim', explode('>', (string) $company)),
            fn ($p) => ! in_array(Str::lower(trim($p, ' .')), self::UNKNOWN, true)));
        if (! $parts) {
            return '';
        }
        $first = $parts[0];
        $last = end($parts);
        $owner = count($parts) === 1 || isset(self::agents()[Str::lower($last)]) ? $first : $last;

        return trim(preg_replace('/[\s,-]+(-\s*)?(f\.?r\.?\s*)?('.self::COUNTRIES.')\.?$/i', '', $owner));
    }

    /** الأسماء اللي أغلب ظهورها كوكيل (الجزء التاني) في الدليل */
    public static function agents(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('eg_brands.agents');
            app()->forgetInstance('eg_brands.agents');
        }
        if (app()->bound('eg_brands.agents')) {
            return app('eg_brands.agents');
        }

        $agents = Cache::remember('eg_brands.agents', 86400, function () {
            $seen = [];
            DB::table('products')->whereNotNull('eg_data')
                ->selectRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(eg_data, '$.company'))) AS c")
                ->orderBy('id')->chunk(5000, function ($rows) use (&$seen) {
                    foreach ($rows as $r) {
                        $p = array_map('trim', explode('>', (string) $r->c));
                        if (count($p) === 1) {
                            $seen[$p[0]]['own'] = ($seen[$p[0]]['own'] ?? 0) + 1;
                        } else {
                            $seen[end($p)]['agent'] = ($seen[end($p)]['agent'] ?? 0) + 1;
                            $seen[$p[0]]['own'] = ($seen[$p[0]]['own'] ?? 0) + 2; // مصنّع: وزنه أكبر
                        }
                    }
                });

            return array_fill_keys(array_keys(array_filter($seen, fn ($s) => ($s['agent'] ?? 0) > ($s['own'] ?? 0))), true);
        });
        app()->instance('eg_brands.agents', $agents);

        return $agents;
    }

    /** مفتاح الشركة: المصنّع من غير نقط ومسافات زيادة */
    public static function key(?string $company): string
    {
        $key = trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\p{N}&+ ]+/u', ' ', Str::lower(self::maker($company)))));

        return in_array($key, self::UNKNOWN, true) ? '' : $key;
    }

    /** اسم العرض: Eva Pharma، MUP، Future Pharmaceutical Industries (FPI) */
    public static function displayName(string $raw): string
    {
        $raw = trim(preg_replace(['/\s+/', '/\s*-\s*/'], [' ', '-'], rtrim(self::maker($raw), '.,;- ')));

        $name = Str::ucfirst(collect(explode(' ', Str::lower($raw)))->map(function (string $w) {
            $core = trim($w, '()[],.');
            if (in_array($core, ['for', 'and', 'of', 'the', 'de'], true)) {
                return $w;
            }
            $fixed = self::ACRONYMS[$core] ?? (in_array($core, self::ACRONYMS, true) || (strlen($core) <= 3 && ! preg_match('/[aeiouy]/', $core) && ctype_alpha($core))
                ? Str::upper($core) : Str::ucfirst($core));

            return $core === '' ? $w : str_replace($core, $fixed, $w);
        })->implode(' '));

        return preg_replace_callback('/(?<=-)\p{Ll}/u', fn ($m) => Str::upper($m[0]), $name);
    }

    /**
     * يعمل ماركة لكل شركة ناقصة ويربط المنتجات اللي من غير ماركة.
     *
     * @return array{brands:int, linked:int}
     */
    public static function sync(): array
    {
        self::agents(fresh: true);

        // الشركات واسمها الأكتر تكرارًا
        $companies = [];
        DB::table('products')->whereNotNull('eg_data')->whereNull('brand_id')
            ->selectRaw("id, JSON_UNQUOTE(JSON_EXTRACT(eg_data, '$.company')) AS company")
            ->orderBy('id')->chunk(5000, function ($rows) use (&$companies) {
                foreach ($rows as $r) {
                    if (($key = self::key($r->company)) !== '') {
                        $companies[$key]['ids'][] = $r->id;
                        $companies[$key]['names'][$r->company] = ($companies[$key]['names'][$r->company] ?? 0) + 1;
                    }
                }
            });

        $map = self::brandMap();
        $slugs = Brand::pluck('slug')->flip()->all();
        $created = 0;
        $linked = 0;
        $now = now();

        foreach ($companies as $key => $c) {
            if (! isset($map[$key])) {
                arsort($c['names']);
                $name = self::displayName((string) array_key_first($c['names']));
                $base = Str::slug($name) ?: 'brand';
                $slug = $base;
                for ($i = 2; isset($slugs[$slug]); $i++) {
                    $slug = $base.'-'.$i;
                }
                $slugs[$slug] = true;
                $map[$key] = Brand::create(['name_en' => $name, 'name_ar' => $name, 'slug' => $slug, 'is_active' => true])->id;
                $created++;
            }
            foreach (array_chunk($c['ids'], 1000) as $ids) {
                $linked += DB::table('products')->whereIn('id', $ids)->whereNull('brand_id')
                    ->update(['brand_id' => $map[$key], 'updated_at' => $now]);
            }
        }

        return ['brands' => $created, 'linked' => $linked];
    }

    /** ماركة شركة واحدة (لربط منتج من صفحة المنتج)؛ بتتعمل لو مش موجودة */
    public static function forCompany(?string $company): ?int
    {
        if (($key = self::key($company)) === '') {
            return null;
        }
        if ($id = self::brandMap()[$key] ?? null) {
            return $id;
        }
        $name = self::displayName((string) $company);

        return Brand::firstOrCreate(
            ['slug' => \App\Support\Slug::unique(Brand::class, $name, fallback: 'brand')],
            ['name_en' => $name, 'name_ar' => $name, 'is_active' => true],
        )->id;
    }

    /** مفتاح → id لكل الماركات (بالاسم الإنجليزي والعربي والـ slug والأسماء البديلة) */
    private static function brandMap(): array
    {
        $map = [];
        $bySlug = [];
        foreach (Brand::get(['id', 'name_en', 'name_ar', 'slug']) as $b) {
            $bySlug[$b->slug] = $b->id;
            foreach ([$b->name_en, $b->name_ar] as $n) {
                if (($k = self::key($n)) !== '') {
                    $map[$k] ??= $b->id;
                }
            }
        }
        foreach (self::ALIASES as $alias => $slug) {
            if (isset($bySlug[$slug])) {
                $map[$alias] = $bySlug[$slug];
            }
        }

        return $map;
    }
}
