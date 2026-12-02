<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** رفع صور المنتجات بالجملة (ZIP أو صور كتير باسم الباركود / SKU) */
class ProductImageController extends Controller
{
    public function create(): View
    {
        $stocked = fn () => Product::whereHas('stock', fn ($s) => $s->where('quantity', '>', 0));

        return view('admin.products.images', [
            'missing' => Product::whereNull('image')->count(),
            'missingStocked' => $stocked()->whereNull('image')->count(),
            'stocked' => $stocked()->count(),
        ]);
    }

    public function store(Request $request, ProductImages $images): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:200'],
            'files.*' => ['file', 'mimes:zip,jpg,jpeg,png,webp', 'max:204800'],
        ], [], ['files' => __('images.files'), 'files.*' => __('images.files')]);

        $r = $images->import($request->file('files'), $request->boolean('replace'));

        return redirect()->route('admin.products.images')
            ->with($r['main'] + $r['gallery'] ? 'success' : 'warning', __('images.done', [
                'main' => $r['main'], 'gallery' => $r['gallery'], 'skipped' => $r['skipped'],
            ]))
            ->with('images_unmatched', array_slice($r['unmatched'], 0, 200))
            ->with('images_unmatched_count', count($r['unmatched']))
            ->with('images_invalid', array_slice($r['invalid'], 0, 50));
    }
}
