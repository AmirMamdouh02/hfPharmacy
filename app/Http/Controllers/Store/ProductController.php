<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::visible()->withAvailability()
            ->with(['category.parent', 'brand', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        // التوفر في كل فرع شغال (من غير أرقام دقيقة: متوفر / كمية محدودة / غير متوفر)
        $stock = $product->stock()
            ->where(fn ($e) => $e->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
            ->pluck('quantity', 'branch_id');
        $branches = Branch::where('is_active', true)->orderBy('id')->get()->map(fn (Branch $b) => (object) [
            'branch' => $b,
            'qty' => (int) ($stock[$b->id] ?? 0),
        ]);

        // بدائل: نفس المادة الفعالة، وبعدها نفس القسم
        $alternatives = collect();
        if ($product->active_ingredient) {
            $alternatives = Product::visible()->withAvailability()->with(['category', 'brand'])
                ->whereKeyNot($product->id)
                ->where('active_ingredient', $product->active_ingredient)
                ->limit(4)->get();
        }

        $related = Product::visible()->withAvailability()->with(['category', 'brand'])
            ->whereKeyNot($product->id)
            ->whereNotIn('id', $alternatives->pluck('id'))
            ->where('category_id', $product->category_id)
            ->inRandomOrder()->limit(4)->get();

        // "شفتها مؤخرًا": آخر 12 منتج في السيشن (الأحدث الأول)
        $recentIds = array_values(array_diff(session('recently_viewed', []), [$product->id]));
        session(['recently_viewed' => array_slice([$product->id, ...$recentIds], 0, 12)]);
        $recent = self::recent(array_slice($recentIds, 0, 6));

        $together = app(\App\Services\Suggestions::class)->for([$product->id], 3);

        return view('store.product', compact('product', 'branches', 'alternatives', 'related', 'recent', 'together'));
    }

    /** المنتجات بنفس ترتيب الأرقام (المنتجات اللي اتقفلت أو اتمسحت بتتشال) */
    public static function recent(array $ids)
    {
        if (! $ids) {
            return collect();
        }

        return Product::visible()->withAvailability()->with(['category.parent', 'brand'])
            ->whereKey($ids)->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids))->values();
    }
}
