<?php

namespace App\Services\DrugInfo;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * فحص التفاعلات بين أدوية السلة من نشرات openFDA:
 * لو نشرة دوا (أ) بتذكر المادة الفعالة لدوا (ب) أو مجموعته (NSAIDs…) في قسم التفاعلات/التحذيرات،
 * بنعتبره "تفاعل محتمل" وننبّه العميل يسأل الصيدلي. ده تنبيه إرشادي مش تشخيص.
 */
class InteractionChecker
{
    public function __construct(private readonly OpenFda $fda) {}

    /**
     * @param  Collection<int, Product>  $products
     * @return array<int, array{a: string, b: string, term: string, snippet: string}>
     */
    public function check(Collection $products): array
    {
        $items = $products->unique('id')->map(fn (Product $p) => [
            'product' => $p,
            'ingredients' => OpenFda::ingredients($p),
        ])->filter(fn ($i) => $i['ingredients'])->values();

        if ($items->count() < 2) {
            return [];
        }

        $labels = $items->mapWithKeys(fn ($i) => [$i['product']->id => $this->fda->forProduct($i['product'])]);

        $warnings = [];
        foreach ($items as $x => $a) {
            foreach ($items as $y => $b) {
                if ($x >= $y) {
                    continue;
                }
                // نفس المادة الفعالة في منتجين = جرعة زيادة محتملة
                $shared = array_values(array_intersect($a['ingredients'], $b['ingredients']));
                if ($shared) {
                    $warnings[] = $this->warning($a['product'], $b['product'], $shared[0], null, 'duplicate');

                    continue;
                }

                $hit = $this->mentions($labels[$a['product']->id] ?? null, $b['ingredients'])
                    ?? $this->mentions($labels[$b['product']->id] ?? null, $a['ingredients']);
                if ($hit) {
                    $warnings[] = $this->warning($a['product'], $b['product'], $hit['term'], $hit['snippet'], 'interaction');
                }
            }
        }

        return $warnings;
    }

    /** النشرة بتذكر واحدة من المواد دي؟ بيرجّع الكلمة والجملة اللي اتذكرت فيها */
    private function mentions(?array $label, array $ingredients): ?array
    {
        $text = $label['interactions_text'] ?? '';
        if ($text === '') {
            return null;
        }

        foreach ($ingredients as $ingredient) {
            foreach (OpenFda::mentionTerms($ingredient) as $term) {
                if (preg_match('/(?<![a-z])'.preg_quote($term, '/').'(?![a-z])/i', $text)) {
                    return ['term' => $term, 'snippet' => $this->snippet($text, $term)];
                }
            }
        }

        return null;
    }

    private function snippet(string $text, string $term): string
    {
        foreach (OpenFda::sentences($text) as $sentence) {
            if (preg_match('/(?<![a-z])'.preg_quote($term, '/').'(?![a-z])/i', $sentence, $m, PREG_OFFSET_CAPTURE)) {
                if (mb_strlen($sentence) <= 220) {
                    return $sentence;
                }
                // جملة طويلة: الجزء اللي حوالين اسم الدوا بس
                $pos = $m[0][1];
                $start = max(0, $pos - 100);
                $start = $start > 0 ? (strrpos(substr($sentence, 0, $start), ' ') ?: $start) : 0;
                $part = trim(substr($sentence, $start, 220));

                return ($start > 0 ? '… ' : '').Str::beforeLast($part, ' ').' …';
            }
        }

        return '';
    }

    private function warning(Product $a, Product $b, string $term, ?string $snippet, string $type): array
    {
        return ['a' => $a->name, 'b' => $b->name, 'term' => $term, 'snippet' => (string) $snippet, 'type' => $type];
    }
}
