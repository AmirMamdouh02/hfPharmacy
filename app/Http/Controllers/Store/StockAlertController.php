<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "بلّغني لما يتوفر": أي حد (حتى من غير حساب) يسيب رقمه على منتج خلص */
class StockAlertController extends Controller
{
    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $data = $request->validate(
            ['phone' => ['required', 'regex:'.AuthController::PHONE_REGEX]],
            ['phone.regex' => __('account.err_phone')],
            ['phone' => __('consultations.phone')],
        );

        // نفس الرقم على نفس المنتج مرة واحدة لحد ما يتبعتله
        StockAlert::firstOrCreate(
            ['product_id' => $product->id, 'phone' => $data['phone'], 'notified_at' => null],
            ['user_id' => $request->user()?->isStaff() ? null : $request->user()?->id, 'locale' => app()->getLocale()],
        );

        $message = __('store.notify_saved');

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message])
            : back()->with('success', $message);
    }
}
