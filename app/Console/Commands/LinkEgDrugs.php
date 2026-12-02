<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\DrugInfo\EgDrugs;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * ربط تلقائي للأدوية الموجودة بدليل الأدوية المصري.
 * بيربط بس لما يلاقي تطابق واضح (الباركود، أو الاسم + التركيز + العبوة)، والباقي بيتربط من فورم المنتج.
 */
class LinkEgDrugs extends Command
{
    protected $signature = 'drugs:link-eg {--dry-run : Show matches without saving}';

    protected $description = 'Auto-link existing medicines to the Egyptian drug database when the match is clear';

    public function handle(EgDrugs $eg): int
    {
        $products = Product::whereNull('eg_drug_id')
            ->where(fn ($q) => $q->where(fn ($q) => $q->whereNotNull('active_ingredient')->where('active_ingredient', '!=', ''))->orWhere('requires_prescription', true))
            ->get();

        $linked = 0;
        foreach ($products as $i => $product) {
            if ($i > 0 && ! app()->runningUnitTests()) {
                usleep(1_100_000);
            }
            $results = $eg->search($product->name_en, 30);
            if ($results === null) {
                $this->error('The Egyptian drug database is not responding.');

                return self::FAILURE;
            }

            $match = self::bestMatch($product, $results);
            if (! $match) {
                $this->line("  - {$product->name_en}: no clear match");

                continue;
            }

            $this->info("  + {$product->name_en} → #{$match['id']} {$match['name']} ({$match['price']} EGP)");
            if (! $this->option('dry-run')) {
                $product->forceFill(['eg_drug_id' => $match['id']] + EgDrugs::snapshot($match))->saveQuietly();
            }
            $linked++;
        }

        $this->info(($this->option('dry-run') ? 'Would link' : 'Linked')." {$linked} of {$products->count()} product(s).");

        return self::SUCCESS;
    }

    /** أوضح تطابق: الباركود، أو كل كلمات الاسم + رقم التركيز + عدد العبوة. لو فيه أكتر من واحد بنفس الدرجة بنسيبه. */
    public static function bestMatch(Product $product, array $results): ?array
    {
        if ($product->barcode) {
            $byCode = array_values(array_filter($results, fn ($d) => $d['barcode'] && $d['barcode'] === $product->barcode));
            if (count($byCode) === 1) {
                return $byCode[0];
            }
        }

        $generic = ['syrup', 'spray', 'tablets', 'tablet', 'capsules', 'cream', 'gel', 'drops', 'suspension'];
        $words = collect(preg_split('/[^a-z0-9]+/', Str::lower($product->name_en)))
            ->filter(fn ($w) => strlen($w) >= 2 && ! in_array($w, $generic, true))->values();
        $numbers = fn (?string $s) => preg_match_all('/\d+(?:\.\d+)?/', (string) $s, $m) ? $m[0] : [];
        $strength = $numbers($product->strength)[0] ?? null;
        $pack = $numbers($product->pack_size)[0] ?? null;

        $scored = [];
        foreach ($results as $d) {
            $name = ' '.Str::lower($d['name']).' ';
            $tokens = preg_split('/[^a-z0-9.]+/', $name);
            if ($words->contains(fn ($w) => ! str_contains($name, $w))) {
                continue;
            }
            if ($strength && ! in_array($strength, $tokens, true) && ! preg_match('/(?<![\d.])'.preg_quote($strength, '/').'\s*(mg|mcg|iu|gm|g|%)/', $name)) {
                continue;
            }
            if ($pack && ! preg_match('/(?<![\d.\/])'.preg_quote($pack, '/').'(?![\d.])\s*(?:f\.?\s?c\.?\s?)?(tabs?|tablets?|caps?|capsules?|ml|gm|g|vials?|pens?|amps?|sachets?)?/', preg_replace('/\d+(?:\.\d+)?\s*(mg|mcg|iu)(\/\d*\s*ml)?/', ' ', $name))) {
                continue;
            }
            // الأقصر أقرب (من غير كلمات زيادة زي "plus" أو "night")
            $extra = count(array_filter($tokens, fn ($t) => preg_match('/^[a-z]{3,}$/', $t) && ! $words->contains($t)));
            $scored[] = [$extra, $d];
        }
        if (! $scored) {
            return null;
        }
        usort($scored, fn ($a, $b) => $a[0] <=> $b[0]);
        if (isset($scored[1]) && $scored[1][0] === $scored[0][0] && $scored[1][1]['price'] !== $scored[0][1]['price']) {
            return null; // اتنين بنفس الدرجة وسعرين مختلفين = مش واضح
        }

        return $scored[0][1];
    }
}
