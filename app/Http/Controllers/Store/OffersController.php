<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** صفحة العروض: كل المنتجات اللي عليها خصم شغال + اللي قرب يخلص بعداد تنازلي */
class OffersController extends Controller
{
    public const SORTS = ['discount', 'price_asc', 'ending'];

    public function index(Request $request): View
    {
        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ]);
        $sort = $data['sort'] ?? 'discount';

        $base = fn () => Product::visible()->onSale();

        // الأقسام الرئيسية اللي فيها عروض (مع العدد)
        $counts = $base()->join('categories as c', 'c.id', '=', 'products.category_id')
            ->selectRaw('COALESCE(c.parent_id, c.id) as root_id, count(*) as n')
            ->groupBy('root_id')->pluck('n', 'root_id');
        $categories = Category::whereKey($counts->keys())->orderBy('sort_order')->get()
            ->each(fn ($c) => $c->offers_count = $counts[$c->id]);

        $category = isset($data['category']) ? $categories->firstWhere('slug', $data['category']) : null;

        $products = $base()->withAvailability()->with(['category.parent', 'brand'])
            ->when($category, fn ($q) => $q->whereHas('category', fn ($c) => $c->whereKey($category->id)->orWhere('parent_id', $category->id)))
            ->when($sort === 'discount', fn ($q) => $q->orderByRaw('(products.price - products.sale_price) / products.price DESC'))
            ->when($sort === 'price_asc', fn ($q) => $q->orderBy('products.sale_price'))
            ->when($sort === 'ending', fn ($q) => $q->orderByRaw('products.sale_ends_at IS NULL')->orderBy('products.sale_ends_at'))
            ->orderBy('products.id')
            ->paginate(24)->withQueryString();

        // بتخلص خلال 7 أيام
        $ending = $base()->withAvailability()->with(['category.parent', 'brand'])
            ->whereNotNull('products.sale_ends_at')->where('products.sale_ends_at', '<=', now()->addDays(7))
            ->orderBy('products.sale_ends_at')->limit(10)->get();

        $stats = [
            'count' => $counts->sum(),
            'max' => (int) round((float) $base()->selectRaw('MAX((price - sale_price) / price) * 100 as m')->value('m')),
        ];

        return view('store.offers', compact('products', 'categories', 'category', 'sort', 'ending', 'stats'));
    }
}
