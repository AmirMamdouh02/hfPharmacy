<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $state = $request->input('state');
        $q = strtoupper(trim((string) $request->input('q')));

        // عدد الكوبونات صغير، فبنحسب الحالة في PHP (بتعتمد على الوقت وعدد الاستخدام)
        $all = Coupon::withUses()
            ->withSum('countedOrders as discount_total', 'discount')
            ->withSum('countedOrders as revenue_total', 'total')
            ->when($q !== '', fn ($query) => $query->where('code', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->get();

        $counts = $all->countBy(fn (Coupon $c) => $c->state());

        return view('admin.coupons.index', [
            'coupons' => $state ? $all->filter(fn (Coupon $c) => $c->state() === $state)->values() : $all,
            'counts' => $counts,
            'state' => $state,
            'q' => $q,
            'totals' => [
                'uses' => $all->sum('uses'),
                'discount' => $all->sum('discount_total'),
                'revenue' => $all->sum('revenue_total'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', [
            'coupon' => new Coupon(['type' => 'percent', 'per_user_limit' => 1, 'is_active' => true]),
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->validated());

        return redirect()->route('admin.coupons.index')
            ->with('success', __('coupons.created', ['code' => $coupon->code]));
    }

    public function edit(Coupon $coupon): View
    {
        $coupon->loadCount(['countedOrders as uses'])
            ->loadSum('countedOrders as discount_total', 'discount')
            ->loadSum('countedOrders as revenue_total', 'total');

        return view('admin.coupons.form', [
            'coupon' => $coupon,
            'recentOrders' => $coupon->orders()->with('branch')->latest()->limit(8)->get(),
            'uniqueCustomers' => $coupon->countedOrders()->distinct('user_id')->count('user_id'),
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validated());

        return redirect()->route('admin.coupons.edit', $coupon)
            ->with('success', __('coupons.updated', ['code' => $coupon->code]));
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        // الكوبون اللي اتستخدم في طلبات بيفضل موجود علشان الفواتير القديمة
        $used = $coupon->orders()->count();
        if ($used > 0) {
            return back()->with('error', __('coupons.err_delete_used', ['code' => $coupon->code, 'count' => $used]));
        }

        $coupon->delete();

        return redirect()->route('admin.coupons.index')
            ->with('success', __('coupons.deleted', ['code' => $coupon->code]));
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', __($coupon->is_active ? 'catalog.activated' : 'catalog.deactivated', ['name' => $coupon->code]));
    }
}
