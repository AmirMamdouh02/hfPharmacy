<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Cart;
use App\Services\DrugInfo\InteractionChecker;
use App\Services\DrugInfo\OpenFda;
use Illuminate\Http\Response;

/**
 * معلومات الأدوية من openFDA (بتتحمّل بعد الصفحة علشان ما تبطّأش التصفح):
 * - النشرة في صفحة المنتج
 * - فحص التفاعلات بين أدوية السلة
 */
class DrugInfoController extends Controller
{
    public function leaflet(Product $product, OpenFda $fda): Response
    {
        abort_unless(Product::visible()->whereKey($product->id)->exists(), 404);

        return response()->view('store.partials.leaflet', [
            'product' => $product,
            'label' => $fda->forProduct($product),
        ])->header('Cache-Control', 'private, max-age=600');
    }

    public function cartCheck(Cart $cart, InteractionChecker $checker): Response
    {
        $products = $cart->summary()['lines']->pluck('product');

        return response()->view('store.partials.interactions', [
            'warnings' => $checker->check($products),
        ]);
    }
}
