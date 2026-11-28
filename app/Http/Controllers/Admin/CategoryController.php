<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Models\Product;
use App\Support\ImageField;
use App\Support\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    /** القائمة + فورم إضافة سريع جنبها */
    public function index(): View
    {
        $categories = Category::whereNull('parent_id')
            ->withCount('products')
            ->with(['children' => fn ($q) => $q->withCount('products')])
            ->orderBy('sort_order')->orderBy('id')
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
            'category' => new Category(['is_active' => true, 'sort_order' => 0]),
            'parents' => $categories,
            'icons' => self::ICONS,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $data['slug'] = Slug::unique(Category::class, $data['name_en'], fallback: 'category');

        $category = Category::create($data);
        ImageField::sync($request, $category, 'image', 'categories');

        return redirect()->route('admin.categories.index')
            ->with('success', __('catalog.categories.created', ['name' => $category->name]));
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::whereNull('parent_id')->whereKeyNot($category->id)->orderBy('sort_order')->get(),
            'icons' => self::ICONS,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        if ($data['name_en'] !== $category->name_en) {
            $data['slug'] = Slug::unique(Category::class, $data['name_en'], $category->id, 'category');
        }

        $category->update($data);
        ImageField::sync($request, $category, 'image', 'categories');

        return redirect()->route('admin.categories.index')
            ->with('success', __('catalog.categories.updated', ['name' => $category->name]));
    }

    public function destroy(Category $category): RedirectResponse
    {
        // ما ينفعش نحذف قسم فيه منتجات (حتى المحذوفة، لأنها لسه مرتبطة بطلبات) أو أقسام فرعية
        $products = Product::withTrashed()->where('category_id', $category->id)->count();
        if ($products > 0) {
            return back()->with('error', __('catalog.categories.err_delete_products', ['name' => $category->name, 'count' => $products]));
        }
        if ($category->children()->exists()) {
            return back()->with('error', __('catalog.categories.err_delete_children', ['name' => $category->name]));
        }

        ImageField::delete($category->image);
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', __('catalog.categories.deleted', ['name' => $category->name]));
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', __($category->is_active ? 'catalog.activated' : 'catalog.deactivated', ['name' => $category->name]));
    }

    /** أيقونات مقترحة لأقسام الصيدلية (Bootstrap Icons) */
    public const ICONS = [
        'bi-capsule', 'bi-capsule-pill', 'bi-prescription2', 'bi-droplet', 'bi-droplet-half', 'bi-heart-pulse',
        'bi-activity', 'bi-thermometer-half', 'bi-bandaid', 'bi-balloon-heart', 'bi-emoji-smile', 'bi-stars',
        'bi-sun', 'bi-flower1', 'bi-eyedropper', 'bi-lungs', 'bi-shield-plus', 'bi-basket', 'bi-gift', 'bi-person-heart',
    ];
}
