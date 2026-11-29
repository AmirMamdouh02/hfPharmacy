<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Wishlist;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $products = $request->user()->wishlist()
            ->visible()->withAvailability()->with(['category.parent', 'brand'])
            ->orderByPivot('created_at', 'desc')
            ->paginate(12);

        return view('store.account.wishlist', compact('products'));
    }

    /** إضافة/شيل منتج من المفضلة (ajax أو فورم عادي) */
    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $user = $request->user();
        $result = $user->wishlist()->toggle($product->id);
        $saved = ! empty($result['attached']);
        Wishlist::forget();

        $message = __($saved ? 'store.wishlist_added' : 'store.wishlist_removed', ['name' => $product->name]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved' => $saved,
                'count' => $user->wishlist()->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
