<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Prescription;
use App\Models\Setting;
use App\Services\Cart;
use App\Services\Checkout;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private readonly Cart $cart, private readonly Checkout $checkout) {}

    public function show(Request $request): View|RedirectResponse
    {
        $summary = $this->cart->summary();
        if ($summary['lines']->isEmpty()) {
            return redirect()->route('store.cart')->with('error', __('checkout.cart_empty'));
        }

        $user = $request->user();
        $branches = $this->checkout->branches($summary['lines']);
        $defaultBranch = $branches->firstWhere('can_fulfill', true)?->branch;
        $addresses = $user->addresses()->orderByDesc('is_default')->latest()->get();

        // روشتات العميل اللي ينفع تتربط بالطلب (لسه ما اتحولتش، ومش مرفوضة، وآخر 30 يوم)
        $prescriptions = $user->prescriptions()
            ->whereIn('status', ['pending', 'reviewing', 'approved'])
            ->whereDoesntHave('order')
            ->where('created_at', '>=', now()->subDays(30))
            ->latest()->get();

        $quote = $this->checkout->quote($summary['subtotal'], $defaultBranch, $addresses->isEmpty() && Checkout::pickupAllowed() ? 'pickup' : 'delivery', null, $user, null, (bool) old('use_points'), $summary['points_base']);

        return view('store.checkout', $summary + [
            'branches' => $branches,
            'defaultBranch' => $defaultBranch,
            'addresses' => $addresses,
            'prescriptions' => $prescriptions,
            'paymentMethods' => Checkout::paymentMethods(),
            'pickupAllowed' => Checkout::pickupAllowed(),
            'quote' => $quote,
            'minOrder' => (float) Setting::get('min_order_total', 0),
        ]);
    }

    /** إعادة حساب الإجمالي لما العميل يغيّر الفرع/التوصيل/الكوبون */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'delivery_type' => ['required', Rule::in(['delivery', 'pickup'])],
            'coupon' => ['nullable', 'string', 'max:30'],
            'delivery_zone_id' => ['nullable', 'integer'],
            'use_points' => ['nullable', 'boolean'],
        ]);

        $summary = $this->cart->summary();
        $branch = isset($data['branch_id']) ? Branch::where('is_active', true)->find($data['branch_id']) : null;
        $zone = $branch && ($data['delivery_zone_id'] ?? null) ? $branch->zones()->where('is_active', true)->find($data['delivery_zone_id']) : null;
        $q = $this->checkout->quote($summary['subtotal'], $branch, $data['delivery_type'], $data['coupon'] ?? null, $request->user(), $zone, (bool) ($data['use_points'] ?? false), $summary['points_base']);

        return response()->json([
            'subtotal' => $q['subtotal'],
            'discount' => $q['discount'],
            'delivery_fee' => $q['delivery_fee'],
            'total' => $q['total'],
            'points_used' => $q['points_used'],
            'points_discount' => $q['points_discount'],
            'points_available' => $q['points_available'],
            'points_to_earn' => $q['points_to_earn'],
            'free_delivery' => $q['free_delivery'],
            'coupon' => $q['coupon']?->code,
            'coupon_error' => $q['coupon_error'],
            'coupon_summary' => $q['coupon']?->summary(),
        ]);
    }

    public function place(Request $request): RedirectResponse
    {
        $user = $request->user();
        $methods = Checkout::paymentMethods();
        $types = Checkout::pickupAllowed() ? ['delivery', 'pickup'] : ['delivery'];

        // الاستلام من الفرع مالوش عنوان
        if ($request->input('delivery_type') === 'pickup') {
            $request->merge(['address_id' => null]);
        }

        // عنوان جديد من نفس الفورم
        if ($request->input('delivery_type') === 'delivery' && $request->input('address_id') === 'new') {
            $address = app(AccountController::class)->createAddress($request, 'new_');
            $request->merge(['address_id' => $address->id]);
        }

        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'delivery_type' => ['required', Rule::in($types)],
            'address_id' => ['nullable', 'required_if:delivery_type,delivery', 'integer', Rule::exists('addresses', 'id')->where('user_id', $user->id)],
            'payment_method' => ['required', Rule::in($methods)],
            'delivery_zone_id' => ['nullable', 'integer'],
            'use_points' => ['nullable', 'boolean'],
            'coupon' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'prescription_id' => ['nullable', 'integer'],
            'prescription_image' => ['nullable', ...array_slice(PrescriptionController::RULES, 1)],
            'agree' => ['accepted'],
        ], [
            'address_id.required_if' => __('checkout.address_required'),
        ], [
            'branch_id' => __('admin.branch'),
            'delivery_type' => __('orders.delivery'),
            'payment_method' => __('orders.payment'),
            'coupon' => __('coupons.fields.code'),
            'prescription_image' => __('account.rx_image'),
            'agree' => __('checkout.agree_label'),
        ]);

        // الروشتة: روشتة قديمة للعميل نفسه، أو صورة جديدة (بتترفع بعد ما كل الشروط تعدّي)
        $prescription = null;
        if (! $request->hasFile('prescription_image') && ($data['prescription_id'] ?? null)) {
            $prescription = Prescription::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'reviewing', 'approved'])
                ->whereDoesntHave('order')
                ->find($data['prescription_id']);
        }

        $order = $this->checkout->place($user, $data, $prescription, $request->file('prescription_image'));

        // الدفع الأونلاين: الطلب اتسجّل، ودلوقتي نودّي العميل على صفحة Paymob
        if ($order->payment_method === 'online') {
            try {
                return redirect()->away(app(\App\Services\Payments\PaymentService::class)->start($order));
            } catch (\RuntimeException) {
                return redirect()->route('store.account.order', ['order' => $order, 'placed' => 1])->with('error', __('payments.unavailable'));
            }
        }

        return redirect()->route('store.account.order', ['order' => $order, 'placed' => 1]);
    }
}
