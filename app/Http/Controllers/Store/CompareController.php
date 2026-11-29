<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Compare;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** مقارنة لحد 4 منتجات جنب بعض (السعر، الحجم، المادة الفعالة، ...) */
class CompareController extends Controller
{
    public function index(): View
    {
        $ids = array_column(Compare::items(), 'id'); // بينضّف القائمة من المنتجات اللي اتشالت

        $products = Product::visible()->whereKey($ids)->withAvailability()
            ->with(['category.parent', 'brand'])->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids))->values();

        // سعر الوحدة: بس لو المنتجات ليها نفس الوحدة (قرص، مل، جرام...)
        $units = $products->mapWithKeys(fn ($p) => [$p->id => $this->unit($p->pack_size)]);
        $sameUnit = $units->filter()->pluck('unit')->unique();
        $showUnit = $products->count() > 1 && $units->filter()->count() === $products->count() && $sameUnit->count() === 1;

        $lowest = $products->count() > 1 ? $products->min(fn ($p) => (float) $p->final_price) : null;

        // اقتراحات من نفس القسم لو لسه فيه مكان
        $suggest = collect();
        if ($products->isNotEmpty() && $products->count() < Compare::MAX) {
            $suggest = Product::visible()->withAvailability()->with(['category.parent', 'brand'])
                ->whereIn('category_id', $products->pluck('category_id')->unique())
                ->whereKeyNot($ids)->orderByDesc('is_featured')->limit(4)->get();
        }

        return view('store.compare', compact('products', 'units', 'showUnit', 'lowest', 'suggest'));
    }

    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless(Product::visible()->whereKey($product->id)->exists(), 404);

        $on = Compare::toggle($product->id);
        $message = match ($on) {
            null => __('compare.full', ['max' => Compare::MAX]),
            true => __('compare.added'),
            false => __('compare.removed'),
        };

        if (! $request->expectsJson()) {
            return back()->with($on === null ? 'error' : 'success', $message);
        }

        return response()->json([
            'ok' => $on !== null,
            'on' => (bool) $on,
            'message' => $message,
            'items' => Compare::items(),
        ], $on === null ? 422 : 200);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        Compare::clear();

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'items' => []])
            : redirect()->route('store.compare');
    }

    /** "24 Tab" => [24, 'tab'] ، "200 ml" => [200, 'ml'] */
    private function unit(?string $pack): ?array
    {
        if (! $pack || ! preg_match('/^\s*(\d+(?:\.\d+)?)\s*([a-z]+)/i', $pack, $m) || (float) $m[1] <= 0) {
            return null;
        }
        $unit = strtolower($m[2]);
        $unit = ['tabs' => 'tab', 'caps' => 'cap', 'pcs' => 'pc', 'pens' => 'pen'][$unit] ?? $unit;

        return ['qty' => (float) $m[1], 'unit' => $unit];
    }
}
