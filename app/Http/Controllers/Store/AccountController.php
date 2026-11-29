<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    /** "حسابي" = طلباتي */
    public function orders(Request $request): View
    {
        $orders = $request->user()->orders()
            ->with('branch')->withCount('items')
            ->latest()->paginate(10);

        $user = $request->user();

        return view('store.account.orders', [
            'orders' => $orders,
            'stats' => [
                'orders' => $user->orders()->count(),
                'active' => $user->orders()->whereIn('status', ['pending', 'confirmed', 'processing', 'shipped'])->count(),
                'prescriptions' => $user->prescriptions()->count(),
                'wishlist' => $user->wishlist()->count(),
            ],
        ]);
    }

    public function order(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $order->load(['items.product', 'branch', 'coupon', 'prescription', 'statusHistory', 'payments']);

        return view('store.account.order', [
            'order' => $order,
            'canCancel' => $order->status === 'pending',
            'justPlaced' => $request->boolean('placed'),
        ]);
    }

    /** العميل يقدر يلغي الطلب طول ما الصيدلية لسه ما أكدتهوش */
    public function cancel(Request $request, Order $order, OrderStatusService $service): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== 'pending') {
            return back()->with('error', __('account.cannot_cancel'));
        }

        $service->transition($order, 'cancelled', $request->user(), __('account.cancelled_by_customer'));

        return redirect()->route('store.account.order', $order)->with('success', __('account.order_cancelled'));
    }

    // ===================== Profile =====================

    public function profile(Request $request): View
    {
        return view('store.account.profile', [
            'user' => $request->user(),
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => $request->filled('email') ? strtolower(trim($request->input('email'))) : null]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:'.AuthController::PHONE_REGEX, Rule::unique('users', 'phone')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], ['phone.regex' => __('account.err_phone')], [
            'name' => __('staff.fields.name'), 'phone' => __('staff.fields.phone'), 'email' => __('staff.fields.email'),
        ]);

        $user->update($data);

        return back()->with('success', __('account.profile_saved'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.current_password' => __('account.err_current_password')], [
            'current_password' => __('account.current_password'), 'password' => __('account.new_password'),
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('success', __('account.password_saved'));
    }

    // ===================== Addresses =====================

    public function storeAddress(Request $request): RedirectResponse
    {
        $address = $this->createAddress($request, 'new_');

        return back()->with('success', __('account.address_saved'))->with('new_address_id', $address->id);
    }

    /** بيستخدمه الـ checkout كمان (عنوان جديد أثناء الطلب) */
    public function createAddress(Request $request, string $prefix = ''): Address
    {
        $f = fn ($k) => $prefix.$k;
        $data = $request->validate([
            $f('label') => ['nullable', 'string', 'max:50'],
            $f('recipient_name') => ['required', 'string', 'max:100'],
            $f('phone') => ['required', 'regex:'.AuthController::PHONE_REGEX],
            $f('city') => ['required', 'string', 'max:100'],
            $f('area') => ['required', 'string', 'max:100'],
            $f('street') => ['required', 'string', 'max:255'],
            $f('building') => ['nullable', 'string', 'max:20'],
            $f('floor') => ['nullable', 'string', 'max:20'],
            $f('apartment') => ['nullable', 'string', 'max:20'],
            $f('landmark') => ['nullable', 'string', 'max:255'],
        ], [$f('phone').'.regex' => __('account.err_phone')], collect(['label', 'recipient_name', 'phone', 'city', 'area', 'street', 'building', 'floor', 'apartment', 'landmark'])
            ->mapWithKeys(fn ($k) => [$f($k) => __('account.address_fields.'.$k)])->all());

        $user = $request->user();
        $first = ! $user->addresses()->exists();

        $address = $user->addresses()->create(collect($data)->mapWithKeys(fn ($v, $k) => [substr($k, strlen($prefix)) => $v])->all() + [
            'is_default' => $first || $request->boolean($f('is_default')),
        ]);

        if ($address->is_default) {
            $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        }

        return $address;
    }

    public function defaultAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', __('account.address_default'));
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
        }

        return back()->with('success', __('account.address_deleted'));
    }
}
