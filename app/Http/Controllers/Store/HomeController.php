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
            'offers' => $base()->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')
                ->orderByRaw('(price - sale_price) / price DESC')->limit(8)->get(),
            'featured' => $base()->where('is_featured', true)->latest()->limit(8)->get(),
            'bestSellers' => $base()
                ->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered']))], 'quantity')
                ->orderByDesc('sold')->limit(8)->get(),
            'brands' => Brand::where('is_active', true)->whereHas('products', fn ($q) => $q->visible())->orderBy('name_en')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
        ]);
    }
}
