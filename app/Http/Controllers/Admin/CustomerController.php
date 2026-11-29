<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /** الطلبات اللي بتتحسب في "إجمالي المشتريات" */
    private const SPENT_STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];

    private const SORTS = ['newest', 'orders', 'spent', 'last_order'];

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'sort']);
        $sort = in_array($filters['sort'] ?? null, self::SORTS, true) ? $filters['sort'] : 'newest';

        $customers = User::where('role', 'customer')
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($q) => $q->whereIn('status', self::SPENT_STATUSES)], 'total')
            ->withMax('orders as last_order_at', 'created_at')
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->when(($filters['status'] ?? '') === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'blocked', fn (Builder $q) => $q->where('is_active', false))
            ->when($sort === 'orders', fn (Builder $q) => $q->orderByDesc('orders_count'))
            ->when($sort === 'spent', fn (Builder $q) => $q->orderByDesc('spent'))
            ->when($sort === 'last_order', fn (Builder $q) => $q->orderByDesc('last_order_at'))
            ->when($sort === 'newest', fn (Builder $q) => $q->latest())
            ->paginate(20)
            ->withQueryString();

        $all = User::where('role', 'customer');

        return view('admin.customers.index', [
            'customers' => $customers,
            'filters' => $filters + ['sort' => $sort],
            'counts' => [
                'total' => (clone $all)->count(),
                'new_month' => (clone $all)->where('created_at', '>=', now()->startOfMonth())->count(),
                'with_orders' => (clone $all)->has('orders')->count(),
                'blocked' => (clone $all)->where('is_active', false)->count(),
            ],
        ]);
    }

    public function show(User $customer): View
    {
        abort_unless($customer->role === 'customer', 404);

        $customer->load(['addresses']);
        $orders = $customer->orders()->with('branch')->withCount('items')->latest()->limit(15)->get();
        $counted = $customer->orders()->whereIn('status', self::SPENT_STATUSES);

        $spent = (float) (clone $counted)->sum('total');
        $ordersCount = (clone $counted)->count();

        // أكتر المنتجات اللي العميل بيشتريها (مفيدة للصيدلي: أدوية مزمنة مثلاً)
        $topProducts = \App\Models\OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $customer->id)
            ->whereIn('orders.status', self::SPENT_STATUSES)
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) qty, COUNT(DISTINCT orders.id) times')
            ->groupBy('order_items.product_name')
            ->orderByDesc('times')->orderByDesc('qty')
            ->limit(5)->get();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'prescriptions' => $customer->prescriptions()->latest()->limit(10)->get(),
            'topProducts' => $topProducts,
            'stats' => [
                'orders' => $customer->orders()->count(),
                'spent' => $spent,
                'avg' => $ordersCount ? $spent / $ordersCount : 0,
                'cancelled' => $customer->orders()->where('status', 'cancelled')->count(),
                'last_order' => $customer->orders()->max('created_at'),
                'coupons' => $customer->orders()->whereNotNull('coupon_id')->count(),
            ],
        ]);
    }

    /** حظر / فك حظر (العميل المحظور ما يقدرش يدخل أو يطلب) */
    public function toggle(User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'customer', 404);

        $customer->update(['is_active' => ! $customer->is_active]);

        return back()->with('success', __($customer->is_active ? 'customers.unblocked' : 'customers.blocked', ['name' => $customer->name]));
    }

    /** تعديل يدوي لنقاط العميل (تعويض، هدية، تصحيح) */
    public function points(\Illuminate\Http\Request $request, User $customer, \App\Services\Loyalty $loyalty): \Illuminate\Http\RedirectResponse
    {
        abort_unless($customer->role === 'customer', 404);
        $data = $request->validate([
            'points' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'note' => ['required', 'string', 'max:150'],
        ], [], ['points' => __('loyalty.points'), 'note' => __('loyalty.adjust_note')]);

        $loyalty->record($customer, 'adjust', (int) $data['points'], null, $data['note'], $request->user());

        return back()->with('success', __('loyalty.adjusted'));
    }
}
