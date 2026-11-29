<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    public function index(): View
    {
        $summary = $this->cart->summary();
        $freeOver = (float) Setting::get('free_delivery_over', 0);
        $minOrder = (float) Setting::get('min_order_total', 0);

        return view('store.cart', $summary + [
            'freeOver' => $freeOver,
            'minOrder' => $minOrder,
            'toFree' => $freeOver > 0 ? max(0, $freeOver - $summary['subtotal']) : null,
            'suggestions' => $this->suggestions($summary['lines']),
        ]);
    }

    /** "ممكن تحتاج كمان": منتجات متوفرة من نفس أقسام اللي في السلة (من غير روشتة) */
    private function suggestions($lines)
    {
        if ($lines->isEmpty()) {
            return collect();
        }

        $inCart = $lines->pluck('product.id');

        // الأول "اتشرى معاه" (اختيار الصيدلي + مشتريات العملاء)، وبعدين من نفس الأقسام
        $paired = app(\App\Services\Suggestions::class)->for($inCart->all(), 5);
        if ($paired->count() >= 5) {
            return $paired;
        }

        return $paired->merge(Product::visible()->withAvailability()->with(['category.parent', 'brand'])
            ->whereIn('category_id', $lines->pluck('product.category_id')->unique())
            ->whereNotIn('id', $inCart)
            ->where('requires_prescription', false)
            ->inRandomOrder()->limit(10)->get()
            ->filter->inStock()->reject(fn ($p) => $paired->contains('id', $p->id)))->take(5)->values();
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_PER_LINE],
        ]);

        $product = Product::visible()->withAvailability()->find($data['product_id']);

        if (! $product || ! $product->inStock()) {
            return $this->respond($request, false, __('store.out_of_stock'));
        }

        $before = $this->cart->raw()[$product->id] ?? 0;
        $wanted = $before + ($data['quantity'] ?? 1);
        $final = $this->cart->add($product, $data['quantity'] ?? 1);

        $message = $final < $wanted
            ? __('store.cart_limited', ['qty' => $final])
            : __('store.added_to_cart', ['name' => $product->name]);

        return $this->respond($request, true, $message, ['line_qty' => $final, 'rx' => $product->requires_prescription]);
    }

    public function update(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_PER_LINE]]);

        $product = Product::visible()->withAvailability()->find($product->id);
        if (! $product) {
            $this->cart->remove((int) $request->route('product')->id);

            return $this->respond($request, false, __('store.out_of_stock'));
        }

        $final = $this->cart->set($product, $data['quantity']);

        return $this->respond($request, true,
            $final < $data['quantity'] ? __('store.cart_limited', ['qty' => $final]) : null,
            ['line_qty' => $final]);
    }

    public function remove(Request $request, int $productId): JsonResponse|RedirectResponse
    {
        $this->cart->remove($productId);

        return $this->respond($request, true, __('store.removed_from_cart'));
    }

    /** JSON للـ ajax، أو redirect لو الجافاسكريبت مقفول */
    private function respond(Request $request, bool $ok, ?string $message, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $summary = $this->cart->summary();

            return response()->json(array_merge([
                'ok' => $ok,
                'message' => $message,
                'count' => $summary['count'],
                'subtotal' => $summary['subtotal'],
            ], $extra), $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
