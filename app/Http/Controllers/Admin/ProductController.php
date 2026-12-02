<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ImageField;
use App\Support\Slug;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category_id', 'brand_id', 'status', 'rx', 'stock', 'image']);
        // الصيدلي بيشوف كميات فرعه بس
        $stockBranch = $request->user()->isAdmin() ? null : (int) ($request->user()->branch_id ?? 0);
        $inBranch = fn (Builder $q) => $q->when($stockBranch !== null, fn ($w) => $w->where('branch_id', $stockBranch));

        $products = Product::query()
            ->with(['category.parent', 'brand'])
            ->withSum(['stock as total_stock' => $inBranch], 'quantity')
            ->withCount(['stock as low_branches' => fn (Builder $q) => $inBranch($q)->whereColumn('quantity', '<=', 'low_stock_threshold')])
            ->withMin(['stock as nearest_expiry' => fn (Builder $q) => $inBranch($q)->where('quantity', '>', 0)], 'expiry_date')
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w
                    ->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('barcode', 'like', $like)
                    ->orWhere('active_ingredient', 'like', $like));
            })
            ->when($filters['category_id'] ?? null, function (Builder $q, $id) {
                // القسم + أقسامه الفرعية
                $ids = Category::where('id', $id)->orWhere('parent_id', $id)->pluck('id');
                $q->whereIn('category_id', $ids);
            })
            ->when($filters['brand_id'] ?? null, fn (Builder $q, $id) => $q->where('brand_id', $id))
            ->when(($filters['status'] ?? '') !== '', fn (Builder $q) => $q->where('is_active', $filters['status'] === 'active'))
            ->when(($filters['rx'] ?? '') !== '', fn (Builder $q) => $q->where('requires_prescription', $filters['rx'] === '1'))
            // نفس تعريف تنبيهات الجرس (Stock::scopeCondition)، والصيدلي على فرعه بس
            ->when(in_array($filters['stock'] ?? '', Stock::CONDITIONS, true), fn (Builder $q) => $q->whereHas(
                'stock', fn (Builder $s) => $s->condition($filters['stock'], $stockBranch)
            ))
            // متوفر في الفرع (أو في أي فرع للأدمن)
            ->when(($filters['stock'] ?? '') === 'in', fn (Builder $q) => $q->whereHas('stock', fn (Builder $s) => $inBranch($s)->where('quantity', '>', 0)))
            ->when(($filters['image'] ?? '') === 'missing', fn (Builder $q) => $q->whereNull('image'))
            ->when(($filters['image'] ?? '') === 'has', fn (Builder $q) => $q->whereNotNull('image'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => $this->categoryOptions(),
            'brands' => Brand::orderBy('name_en')->get(),
            'counts' => [
                'all' => Product::count(),
                'active' => Product::where('is_active', true)->count(),
                'rx' => Product::where('requires_prescription', true)->count(),
                'low' => Product::whereHas('stock', fn (Builder $s) => $s->condition('low', $stockBranch))->count(),
            ],
        ]);
    }

    /**
     * بحث سريع (JSON) لاختيار المنتجات في الروشتات والطلبات.
     * بيرجّع المخزون المتاح في الفرع المطلوب.
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        $term = trim((string) $request->input('q'));
        $branchId = (int) $request->input('branch_id');

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        $products = Product::active()
            ->where(fn (Builder $w) => $w
                ->where('name_ar', 'like', $like)
                ->orWhere('name_en', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('barcode', 'like', $like)
                ->orWhere('active_ingredient', 'like', $like))
            ->with(['stock' => fn ($q) => $q->where('branch_id', $branchId)])
            ->orderBy('name_en')
            ->limit(15)
            ->get();

        return response()->json($products->map->toPickerArray());
    }

    public function create(): View
    {
        return view('admin.products.create', $this->formData(new Product([
            'is_active' => true,
            'sku' => $this->nextSku(),
        ])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            $data = $this->productData($request);
            $data['sku'] ??= $this->nextSku();
            $data['slug'] = $this->uniqueSlug($data['name_en']);

            $product = Product::create($data);
            $this->saveImages($request, $product);
            $this->saveStock($request, $product);
            $this->saveSuggestions($request, $product);

            return $product;
        });
        $warn = $this->syncEgDrug($request, $product);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', __('products.created', ['name' => $product->name]))
            ->with('warning', $warn);
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', $this->formData($product->load(['images', 'branches', 'suggestions'])));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $data = $this->productData($request);
            $data['sku'] ??= $product->sku;
            if ($product->name_en !== $data['name_en']) {
                $data['slug'] = $this->uniqueSlug($data['name_en'], $product->id);
            }

            $product->update($data);
            $this->saveImages($request, $product);
            $this->saveStock($request, $product);
            $this->saveSuggestions($request, $product);
        });
        $warn = $this->syncEgDrug($request, $product);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', __('products.updated'))
            ->with('warning', $warn);
    }

    public function destroy(Product $product): RedirectResponse
    {
        // حذف ناعم: المنتج بيختفي من المتجر بس بيفضل في الطلبات القديمة
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', __('products.deleted', ['name' => $product->name]));
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', __($product->is_active ? 'products.activated' : 'products.deactivated', ['name' => $product->name]));
    }

    // ===================== Helpers =====================

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => $this->categoryOptions(),
            // الماركات المفعّلة + ماركة المنتج الحالية حتى لو متوقفة (علشان ما تتمسحش بالغلط عند الحفظ)
            'brands' => Brand::where('is_active', true)
                ->when($product->brand_id, fn ($q) => $q->orWhere('id', $product->brand_id))
                ->orderBy('name_en')->get(),
            'branches' => Branch::orderBy('id')->get(),
            'dosageForms' => ['Tablets', 'Capsules', 'Syrup', 'Suspension', 'Injection', 'Cream', 'Gel', 'Ointment', 'Drops', 'Spray', 'Powder', 'Device'],
        ];
    }

    /** الأقسام مترتبة: الرئيسي وتحته الفرعي */
    private function categoryOptions()
    {
        return Category::whereNull('parent_id')->with('children')->orderBy('sort_order')->get();
    }

    private function productData(ProductRequest $request): array
    {
        return collect($request->validated())
            ->except(['image', 'gallery', 'remove_gallery', 'remove_image', 'stock', 'suggestions', 'eg_drug_id'])
            ->all();
    }

    /**
     * ربط المنتج بدليل الأدوية المصري (أو فك الربط). بيرجّع رسالة تنبيه لو الدليل ما ردّش.
     */
    private function syncEgDrug(ProductRequest $request, Product $product): ?string
    {
        $id = $request->integer('eg_drug_id') ?: null;
        $eg = app(\App\Services\DrugInfo\EgDrugs::class);

        if (! $id) {
            if ($product->eg_drug_id) {
                $eg->unlink($product);
            }

            return null;
        }
        if ($id === $product->eg_drug_id && $product->eg_data) {
            return null;
        }

        return $eg->link($product, $id) ? null : __('egdrugs.link_failed');
    }

    /** "اتشرى معاه" بالترتيب اللي الصيدلي اختاره (ومينفعش المنتج يقترح نفسه) */
    private function saveSuggestions(ProductRequest $request, Product $product): void
    {
        $ids = array_values(array_diff(array_map('intval', (array) $request->input('suggestions', [])), [$product->id]));
        $product->suggestions()->sync(collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort' => $i]])->all());
    }

    private function saveImages(ProductRequest $request, Product $product): void
    {
        $resizer = app(\App\Services\ProductImages::class);
        if ($request->hasFile('image') && ($path = $resizer->store((string) file_get_contents($request->file('image')->getRealPath())))) {
            ImageField::delete($product->image);
            $product->update(['image' => $path]);
        } elseif ($request->boolean('remove_image') && $product->image) {
            ImageField::delete($product->image);
            $product->update(['image' => null]);
        }

        if ($ids = $request->input('remove_gallery')) {
            $product->images()->whereIn('id', $ids)->get()->each(function ($img) {
                ImageField::delete($img->path);
                $img->delete();
            });
        }

        $order = (int) $product->images()->max('sort_order');
        foreach ($request->file('gallery', []) as $file) {
            $product->images()->create([
                'path' => $resizer->store((string) file_get_contents($file->getRealPath())) ?? $file->store('products/gallery', 'public'),
                'sort_order' => ++$order,
            ]);
        }
    }

    private function saveStock(ProductRequest $request, Product $product): void
    {
        $sync = [];
        $defaultThreshold = (int) \App\Models\Setting::get('low_stock_threshold', 10);
        foreach (Branch::pluck('id') as $branchId) {
            $row = $request->input("stock.$branchId", []);
            $sync[$branchId] = [
                'quantity' => (int) ($row['quantity'] ?? 0),
                'low_stock_threshold' => (int) ($row['low_stock_threshold'] ?? $defaultThreshold),
                'expiry_date' => $row['expiry_date'] ?? null,
            ];
        }
        $product->branches()->sync($sync);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        return Slug::unique(Product::class, $name, $ignoreId, 'product');
    }

    private function nextSku(): string
    {
        $last = Product::withTrashed()->where('sku', 'like', 'HF-%')->orderByDesc('sku')->value('sku');
        $n = $last ? (int) Str::after($last, 'HF-') + 1 : 1;

        return 'HF-'.str_pad($n, 5, '0', STR_PAD_LEFT);
    }
}
