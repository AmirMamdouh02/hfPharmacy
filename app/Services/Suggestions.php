<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "اتشرى معاه": الأول اللي الصيدلي اختاره، وبعدين المنتجات اللي العملاء اشتروها مع المنتج ده فعلًا.
 * بيرجّع منتجات ظاهرة ومتوفرة بس.
 */
class Suggestions
{
    /** @param  int[]  $productIds */
    public function for(array $productIds, int $limit = 4): Collection
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if (! $productIds) {
            return collect();
        }

        // 1) اختيار الصيدلي
        $manual = DB::table('product_suggestions')->whereIn('product_id', $productIds)
            ->orderBy('sort')->pluck('suggested_id')->all();

        // 2) اتشروا مع بعض في نفس الطلب (من غير الطلبات الملغية)
        $together = DB::table('order_items as a')
            ->join('order_items as b', 'a.order_id', '=', 'b.order_id')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->whereIn('a.product_id', $productIds)
            ->whereNotIn('b.product_id', $productIds)
            ->whereNotIn('o.status', ['cancelled'])
            ->groupBy('b.product_id')
            ->orderByRaw('count(*) desc')
            ->limit(20)
            ->pluck('b.product_id')->all();

        $ids = array_values(array_diff(array_unique([...$manual, ...$together]), $productIds));
        if (! $ids) {
            return collect();
        }

        return Product::visible()->withAvailability()->with(['category.parent', 'brand'])
            ->whereKey($ids)->get()
            ->filter->inStock()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids))
            ->take($limit)->values();
    }
}
