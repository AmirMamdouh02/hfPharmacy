<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $base = fn () => Product::visible()->withAvailability()->with(['category.parent', 'brand']);
        $counts = Category::visibleProductCounts();

        return view('store.home', [
            // عدد المنتجات = منتجات القسم نفسه + أقسامه الفرعية المفعّلة
            // عدد المنتجات = منتجات القسم نفسه + أقسامه الفرعية المفعّلة (الأعداد متخزّنة 10 دقايق)
            'categories' => Category::whereNull('parent_id')->where('is_active', true)
                ->with(['children' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')->get()
                ->each(function (Category $c) use ($counts) {
                    $c->children->each(fn (Category $ch) => $ch->products_count = $counts[$ch->id] ?? 0);
                    $c->products_count = ($counts[$c->id] ?? 0) + $c->children->sum('products_count');
                }),
            'offers' => $base()->onSale()
                ->orderByRaw('(price - sale_price) / price DESC')->limit(10)->get(),
            // وصل حديثاً: من المتوفر بس (مش أصناف الدليل اللي لسه ما وصلتش)
            'newArrivals' => $base()->whereHas('stock', fn ($s) => $s->where('quantity', '>', 0))->latest()->limit(10)->get(),
            // "حسب المشكلة": من الدليل الصحي (لو موجود)، وإلا الأقسام الفرعية
            'concerns' => \App\Models\HealthConcern::active()->orderBy('sort_order')->orderBy('id')->get(),
            // "تسوّق حسب احتياجك": الأقسام الفرعية اللي فيها منتجات
            'needs' => Category::whereNotNull('parent_id')->where('is_active', true)
                ->whereHas('parent', fn ($q) => $q->where('is_active', true))
                ->with('parent')->orderBy('sort_order')->get()
                ->each(fn (Category $c) => $c->products_count = $counts[$c->id] ?? 0)
                ->filter(fn (Category $c) => $c->products_count > 0)->values(),
            'recent' => ProductController::recent(array_slice(session('recently_viewed', []), 0, 10)),
            'faqs' => array_slice(__('pages.faq_page.items'), 0, 5),
            'featured' => $base()->where('is_featured', true)->latest()->limit(10)->get(),
            'bestSellers' => $this->bestSellers($base),
            'brands' => Brand::popular(18),
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
            // أرقام حقيقية للهيرو
            'heroStats' => [
                'products' => array_sum($counts),
                'categories' => Category::where('is_active', true)->count(),
            ],
        ]);
    }

    /**
     * الأكثر مبيعًا: بنجمع المبيعات من جدول الطلبات (صغير) بدل ما نحسبها لكل منتج.
     * لو المبيعات أقل من 10 أصناف بنكمّل بأحدث المتوفر، زي ما كانت القايمة بتتملا قبل كده.
     */
    private function bestSellers(\Closure $base): Collection
    {
        $sold = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id AS pid, SUM(order_items.quantity) AS sold')
            ->orderByDesc('sold')->limit(40)->pluck('sold', 'pid');

        $top = $base()->whereKey($sold->keys())->get()
            ->each(fn (Product $p) => $p->sold = (int) $sold[$p->id])
            ->sortByDesc('sold')->take(10)->values();

        // التكملة: الأحدث من المتوفر في الفروع، وبعدين الأحدث عمومًا (بالـ id، من غير ترتيب تقيل)
        $stocked = DB::table('branch_product')->where('quantity', '>', 0)->select('product_id');
        // (الأحدث عمومًا: بناخد آخر 100 id بالمفتاح الأساسي الأول، علشان MySQL ما يرتّبش كل المنتجات)
        $latestIds = fn () => Product::where('is_active', true)->latest('id')->limit(100)->pluck('id');
        foreach ([fn ($q) => $q->whereIn('products.id', $stocked), fn ($q) => $q->whereKey($latestIds())] as $scope) {
            if ($top->count() >= 10) {
                break;
            }
            $top = $top->concat($scope($base())->whereKeyNot($top->pluck('id'))
                ->latest('products.id')->limit(10 - $top->count())->get());
        }

        return $top;
    }
}
