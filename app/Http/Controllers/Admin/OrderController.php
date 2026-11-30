<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['q', 'status', 'branch_id', 'payment_method', 'payment_status', 'delivery_type', 'from', 'to']);

        $base = Order::visibleTo($user);

        $orders = (clone $base)
            ->with('branch')
            ->withCount('items')
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(fn (Builder $w) => $w
                    ->where('number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%"));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $s) => $q->where('status', $s))
            ->when($user->isAdmin() && ($filters['branch_id'] ?? null), fn (Builder $q) => $q->where('branch_id', $filters['branch_id']))
            ->when($filters['payment_method'] ?? null, fn (Builder $q, $v) => $q->where('payment_method', $v))
            ->when($filters['payment_status'] ?? null, fn (Builder $q, $v) => $q->where('payment_status', $v))
            ->when($filters['delivery_type'] ?? null, fn (Builder $q, $v) => $q->where('delivery_type', $v))
            ->when($filters['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // عدد الطلبات في كل حالة (للتابات فوق)
        $statusCounts = (clone $base)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'branches' => $user->isAdmin() ? Branch::orderBy('id')->get() : collect(),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->isVisibleTo($request->user()), 403);

        $order->load([
            'payments', 'items.product.category',
            'branch',
            'user',
            'coupon',
            'prescription',
            'statusHistory.changedBy',
        ]);

        // المخزون المتاح في فرع الطلب لكل منتج (يفيد الصيدلي قبل التأكيد)
        $stock = \App\Models\Stock::where('branch_id', $order->branch_id)
            ->whereIn('product_id', $order->items->pluck('product_id')->filter())
            ->pluck('quantity', 'product_id');

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => OrderStatusService::allowedNext($order),
            'stock' => $stock,
        ]);
    }

    public function updateStatus(Request $request, Order $order, OrderStatusService $service): RedirectResponse
    {
        abort_unless($order->isVisibleTo($request->user()), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'status' => __('admin.status'),
            'note' => __('orders.note'),
        ]);

        $service->transition($order, $data['status'], $request->user(), $data['note'] ?? null);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', __('orders.status_updated', ['status' => __('admin.status_'.$data['status'])]));
    }

    public function invoice(Request $request, Order $order): View
    {
        abort_unless($order->isVisibleTo($request->user()), 403);

        return view('admin.orders.invoice', [
            'order' => $order->load(['items', 'branch', 'coupon']),
        ]);
    }

    /** إيصال صغير لطابعات الكاشير الحرارية (58 أو 80 مم) */
    public function receipt(Request $request, Order $order): View
    {
        abort_unless($order->isVisibleTo($request->user()), 403);

        return view('admin.orders.receipt', [
            'order' => $order->load(['items', 'branch', 'coupon']),
            'width' => $request->integer('w') === 58 ? 58 : 80,
        ]);
    }

    /** استرداد مبلغ طلب أونلاين اتلغى (الأدمن بس) */
    public function refund(Order $order, \App\Services\Payments\PaymentService $payments): RedirectResponse
    {
        abort_unless($order->isVisibleTo(request()->user()), 403);

        if ($order->payment_status !== 'refund_pending') {
            return back();
        }

        try {
            $payment = $payments->refund($order);
        } catch (\RuntimeException $e) {
            return back()->with('error', __('payments.refund_failed', ['reason' => \Illuminate\Support\Str::limit($e->getMessage(), 150)]));
        }

        return back()->with('success', __('payments.refunded', ['amount' => number_format((float) $payment->amount, 2).' '.__('admin.currency')]));
    }

    /** تسليم الطلب لمندوب من نفس الفرع */
    public function assignCourier(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'courier_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')
                ->where('role', 'courier')->where('is_active', true)->where('branch_id', $order->branch_id)],
        ], [], ['courier_id' => __('admin.role_courier')]);

        $order->update(['courier_id' => $data['courier_id'] ?? null]);

        return back()->with('success', __('courier.assigned'));
    }
}
