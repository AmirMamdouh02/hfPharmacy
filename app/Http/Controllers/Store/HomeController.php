<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $base = fn () => Product::visible()->withAvailability()->with(['category.parent', 'brand']);

        return view('store.home', [
            // عدد المنتجات = منتجات القسم نفسه + أقسامه الفرعية المفعّلة
            'categories' => Category::whereNull('parent_id')->where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->visible()])
                ->with(['children' => fn ($q) => $q->where('is_active', true)->withCount(['products' => fn ($p) => $p->visible()])])
                ->orderBy('sort_order')->get()
                ->each(fn (Category $c) => $c->products_count += $c->children->sum('products_count')),
            'offers' => $base()->onSale()
                ->orderByRaw('(price - sale_price) / price DESC')->limit(10)->get(),
            // وصل حديثاً: من المتوفر بس (مش أصناف الدليل اللي لسه ما وصلتش)
            'newArrivals' => $base()->whereHas('stock', fn ($s) => $s->where('quantity', '>', 0))->latest()->limit(10)->get(),
            // "حسب المشكلة": من الدليل الصحي (لو موجود)، وإلا الأقسام الفرعية
            'concerns' => \App\Models\HealthConcern::active()->orderBy('sort_order')->orderBy('id')->get(),
            // "تسوّق حسب احتياجك": الأقسام الفرعية اللي فيها منتجات
            'needs' => Category::whereNotNull('parent_id')->where('is_active', true)
                ->whereHas('parent', fn ($q) => $q->where('is_active', true))
                ->withCount(['products' => fn ($q) => $q->visible()])
                ->with('parent')->orderBy('sort_order')->get()
                ->filter(fn (Category $c) => $c->products_count > 0)->values(),
            'recent' => ProductController::recent(array_slice(session('recently_viewed', []), 0, 10)),
            'faqs' => array_slice(__('pages.faq_page.items'), 0, 5),
            'featured' => $base()->where('is_featured', true)->latest()->limit(10)->get(),
            'bestSellers' => $base()
                ->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered']))], 'quantity')
                ->orderByDesc('sold')->limit(10)->get(),
            'brands' => Brand::where('is_active', true)->whereHas('products', fn ($q) => $q->visible())->orderBy('name_en')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
            // أرقام حقيقية للهيرو
            'heroStats' => [
                'products' => Product::visible()->count(),
                'categories' => Category::where('is_active', true)->count(),
            ],
        ]);
    }
}
