<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::visible()->withAvailability()
            ->with(['category.parent', 'brand', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        // التوفر في كل فرع شغال (من غير أرقام دقيقة: متوفر / كمية محدودة / غير متوفر)
        $stock = $product->stock()
            ->where(fn ($e) => $e->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
            ->pluck('quantity', 'branch_id');
        $branches = Branch::where('is_active', true)->orderBy('id')->get()->map(fn (Branch $b) => (object) [
            'branch' => $b,
            'qty' => (int) ($stock[$b->id] ?? 0),
        ]);

        // بدائل: نفس المادة الفعالة، وبعدها نفس القسم
        $alternatives = collect();
        if ($product->active_ingredient) {
            $alternatives = Product::visible()->withAvailability()->with(['category', 'brand'])
                ->whereKeyNot($product->id)
                ->where('active_ingredient', $product->active_ingredient)
                ->limit(4)->get();
        }

        $related = Product::visible()->withAvailability()->with(['category', 'brand'])
            ->whereKeyNot($product->id)
            ->whereNotIn('id', $alternatives->pluck('id'))
            ->where('category_id', $product->category_id)
            ->inRandomOrder()->limit(4)->get();

        return view('store.product', compact('product', 'branches', 'alternatives', 'related'));
    }
}
