<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Checkout;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** العميل بيبدأ الدفع الأونلاين لطلبه، أو بيحوّله لكاش */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function start(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if (! $order->awaitingOnlinePayment()) {
            return redirect()->route('store.account.order', $order);
        }

        try {
            return redirect()->away($this->payments->start($order));
        } catch (RuntimeException) {
            return redirect()->route('store.account.order', $order)->with('error', __('payments.unavailable'));
        }
    }

    public function cash(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->awaitingOnlinePayment() && in_array('cash', Checkout::paymentMethods(), true)) {
            $this->payments->switchToCash($order);

            return redirect()->route('store.account.order', $order)->with('success', __('payments.switched_to_cash'));
        }

        return redirect()->route('store.account.order', $order);
    }
}
