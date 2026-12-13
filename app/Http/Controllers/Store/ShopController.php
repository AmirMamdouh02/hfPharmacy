<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public const SORTS = ['popular', 'newest', 'price_asc', 'price_desc', 'discount'];

    public function index(Request $request, ?Category $category = null, ?Brand $brand = null): View
    {
        abort_if($category && (! $category->is_active || ($category->parent && ! $category->parent->is_active)), 404);
        abort_if($brand && ! $brand->is_active, 404);

        $filters = $request->only(['q', 'brand', 'min', 'max', 'in_stock', 'offers', 'rx', 'sort']);
        $sort = in_array($filters['sort'] ?? null, self::SORTS, true) ? $filters['sort'] : 'popular';
        $term = trim((string) ($filters['q'] ?? ''));

        $query = Product::visible()->joinListingStats($sort === 'popular')
            ->when($category, function (Builder $q) use ($category) {
                $ids = $category->children()->where('is_active', true)->pluck('id')->push($category->id);
                $q->whereIn('category_id', $ids);
            })
            ->when($brand, fn (Builder $q) => $q->where('brand_id', $brand->id))
            ->when(! $brand && ($filters['brand'] ?? null), fn (Builder $q) => $q->whereIn('brand_id', (array) $filters['brand']))
            ->when($term !== '', fn (Builder $q) => $this->search($q, $term))
            ->when(is_numeric($filters['min'] ?? null), fn (Builder $q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $filters['min']]))
            ->when(is_numeric($filters['max'] ?? null), fn (Builder $q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $filters['max']]))
            ->when($filters['offers'] ?? null, fn (Builder $q) => $q->onSale())
            ->when(($filters['rx'] ?? '') === '0', fn (Builder $q) => $q->where('requires_prescription', false))
            ->when($filters['in_stock'] ?? null, fn (Builder $q) => $q->whereHas('stock', fn ($s) => $s->where('quantity', '>', 0)
                ->whereHas('branch', fn ($b) => $b->where('is_active', true))));

        // المتوفر الأول (الدليل فيه آلاف الأصناف من غير مخزون)، وبعدين الترتيب اللي العميل اختاره
        $query->orderByRaw('COALESCE(av.qty, 0) > 0 DESC');

        match ($sort) {
            'newest' => $query,
            'price_asc' => $query->orderByRaw('COALESCE(products.sale_price, products.price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(products.sale_price, products.price) DESC'),
            'discount' => $query->orderByRaw('CASE WHEN products.sale_price IS NULL THEN 0 ELSE (products.price - products.sale_price) / products.price END DESC'),
            default => $query->orderByDesc('products.is_featured')->orderByRaw('COALESCE(sd.sold, 0) DESC'),
        };
        $query->orderByDesc('products.id'); // ترتيب ثابت بين الصفحات

        // بنرتّب ونقسّم الصفحات على الـ id بس (أخف بكتير من ترتيب صفوف كاملة)، وبعدين نجيب الـ 16 منتج
        $products = $query->paginate(16, ['products.id'])->withQueryString();
        $ids = $products->getCollection()->pluck('id')->all();
        $products->setCollection(Product::withAvailability()->with(['category.parent', 'brand'])->whereKey($ids)->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))->values());

        // أكتر الماركات في القسم الحالي (للفلتر) + اللي متعلّم عليها
        $selected = array_map('intval', (array) ($filters['brand'] ?? []));
        $brands = Brand::popular(30, $category ? $category->children()->pluck('id')->push($category->id) : null);
        if ($missing = array_diff($selected, $brands->pluck('id')->all())) {
            $brands = Brand::where('is_active', true)->whereIn('id', $missing)->get()->concat($brands);
        }

        return view('store.shop', [
            'products' => $products,
            'category' => $category?->load(['children' => fn ($q) => $q->where('is_active', true), 'parent']),
            'brand' => $brand,
            'brands' => $brand ? collect() : $brands,
            'categories' => Category::whereNull('parent_id')->where('is_active', true)
                ->with(['children' => fn ($q) => $q->where('is_active', true)])->orderBy('sort_order')->get(),
            'filters' => $filters + ['sort' => $sort],
            'term' => $term,
        ]);
    }

    public function category(Request $request, Category $category): View
    {
        return $this->index($request, $category);
    }

    public function brand(Request $request, Brand $brand): View
    {
        return $this->index($request, null, $brand);
    }

    /** كل الماركات: الأشهر، أو حرف معيّن، أو بحث */
    public function brands(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $letter = mb_strtoupper(mb_substr((string) $request->query('letter'), 0, 1));
        $counts = Brand::visibleCounts();
        $first = fn (Brand $b) => ctype_alpha($c = strtoupper(substr($b->name_en, 0, 1))) ? $c : '#';

        $all = Brand::where('is_active', true)->whereIn('id', array_keys($counts))
            ->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'slug', 'logo'])
            ->each(fn (Brand $b) => $b->products_total = $counts[$b->id]);

        $list = match (true) {
            $q !== '' => $all->filter(fn (Brand $b) => Str::contains($b->name_en, $q, true) || Str::contains((string) $b->name_ar, $q, true)),
            $letter !== '' => $all->filter(fn (Brand $b) => $first($b) === $letter),
            default => $all->sortByDesc('products_total')->take(60),
        };

        return view('store.brands', [
            'brands' => $list->values(),
            'letters' => $all->map($first)->unique()->sort()->values(),
            'total' => $all->count(),
            'q' => $q,
            'letter' => $letter,
        ]);
    }

    /** اقتراحات البحث وإنت بتكتب */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 2) {
            return response()->json(['products' => [], 'categories' => []]);
        }

        $products = $this->search(Product::visible()->withAvailability(), $term)
            ->with('category')->limit(6)->get()
            ->map(fn (Product $p) => [
                'name' => $p->name,
                'meta' => collect([$p->strength, $p->pack_size])->filter()->implode(' · '),
                'price' => number_format((float) $p->final_price, 2),
                'url' => route('store.product', $p->slug),
                'image' => $p->image_url,
                'icon' => $p->category->icon ?? 'bi-capsule',
                'in_stock' => $p->inStock(),
            ]);

        $like = '%'.$this->escape($term).'%';
        $categories = Category::where('is_active', true)
            ->where(fn ($q) => $q->where('name_ar', 'like', $like)->orWhere('name_en', 'like', $like))
            ->limit(3)->get()
            ->map(fn (Category $c) => ['name' => $c->name, 'url' => route('store.category', $c->slug)]);

        return response()->json(['products' => $products, 'categories' => $categories]);
    }

    /** البحث بالاسم (عربي/إنجليزي)، المادة الفعالة، الماركة، الكود، أو الباركود */
    private function search(Builder $q, string $term): Builder
    {
        $like = '%'.$this->escape($term).'%';

        return $q->where(fn (Builder $w) => $w
            ->where('name_ar', 'like', $like)
            ->orWhere('name_en', 'like', $like)
            ->orWhere('active_ingredient', 'like', $like)
            ->orWhere('sku', $term)
            ->orWhere('barcode', $term)
            // IN على الماركات المطابقة (جدول صغير) بدل whereHas لكل منتج
            ->orWhereIn('products.brand_id', Brand::query()->where(fn ($b) => $b->where('name_ar', 'like', $like)->orWhere('name_en', 'like', $like))->select('id')));
    }

    private function escape(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term);
    }
}
