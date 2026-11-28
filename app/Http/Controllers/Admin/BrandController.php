<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Support\ImageField;
use App\Support\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));

        $brands = Brand::withCount('products')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name_ar', 'like', "%{$q}%")
                ->orWhere('name_en', 'like', "%{$q}%")))
            ->orderBy('name_en')
            ->paginate(20)
            ->withQueryString();

        return view('admin.brands.index', [
            'brands' => $brands,
            'brand' => new Brand(['is_active' => true]),
            'q' => $q,
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'remove_logo']);
        $data['slug'] = Slug::unique(Brand::class, $data['name_en'], fallback: 'brand');

        $brand = Brand::create($data);
        ImageField::sync($request, $brand, 'logo', 'brands');

        return redirect()->route('admin.brands.index')
            ->with('success', __('catalog.brands.created', ['name' => $brand->name]));
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', ['brand' => $brand->loadCount('products')]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'remove_logo']);
        if ($data['name_en'] !== $brand->name_en) {
            $data['slug'] = Slug::unique(Brand::class, $data['name_en'], $brand->id, 'brand');
        }

        $brand->update($data);
        ImageField::sync($request, $brand, 'logo', 'brands');

        return redirect()->route('admin.brands.index')
            ->with('success', __('catalog.brands.updated', ['name' => $brand->name]));
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $count = $brand->products()->count();
        if ($count > 0) {
            return back()->with('error', __('catalog.brands.err_delete_products', ['name' => $brand->name, 'count' => $count]));
        }

        ImageField::delete($brand->logo);
        $brand->delete();

        return redirect()->route('admin.brands.index')
            ->with('success', __('catalog.brands.deleted', ['name' => $brand->name]));
    }

    public function toggle(Brand $brand): RedirectResponse
    {
        $brand->update(['is_active' => ! $brand->is_active]);

        return back()->with('success', __($brand->is_active ? 'catalog.activated' : 'catalog.deactivated', ['name' => $brand->name]));
    }
}
