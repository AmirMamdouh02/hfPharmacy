<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\RefillReminder;
use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** "أدويتي الشهرية": تذكير بإعادة طلب الأدوية المزمنة */
class RefillController extends Controller
{
    public function index(Request $request): View
    {
        return view('store.account.refills', [
            'reminders' => $request->user()->refillReminders()->with('product.category.parent')
                ->orderByDesc('is_active')->orderBy('next_date')->get(),
        ]);
    }

    /** من صفحة المنتج: تذكير جديد أو تعديل الموجود */
    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        $data = $this->validated($request);

        $request->user()->refillReminders()->updateOrCreate(
            ['product_id' => $product->id],
            $data + ['is_active' => true, 'last_notified_for' => null],
        );

        return back()->with('success', __('refill.saved', ['date' => $data['next_date']->translatedFormat('d M Y')]));
    }

    /** من صفحة الطلب: تذكير بكل منتجات الطلب (كل 30 يوم من النهارده) */
    public function fromOrder(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        foreach ($order->items()->with('product')->get() as $item) {
            if (! $item->product || $item->product->trashed() || ! $item->product->is_active) {
                continue;
            }
            $request->user()->refillReminders()->updateOrCreate(
                ['product_id' => $item->product_id],
                ['quantity' => min(99, $item->quantity), 'interval_days' => 30, 'next_date' => today()->addDays(30), 'is_active' => true, 'last_notified_for' => null],
            );
        }

        return redirect()->route('store.account.refills')->with('success', __('refill.saved_order'));
    }

    public function update(Request $request, RefillReminder $refill): RedirectResponse
    {
        $this->own($request, $refill);
        $refill->update($this->validated($request) + ['last_notified_for' => null]);

        return back()->with('success', __('refill.updated'));
    }

    public function toggle(Request $request, RefillReminder $refill): RedirectResponse
    {
        $this->own($request, $refill);
        $refill->update(['is_active' => ! $refill->is_active]);

        return back()->with('success', __($refill->is_active ? 'refill.resumed' : 'refill.paused'));
    }

    public function destroy(Request $request, RefillReminder $refill): RedirectResponse
    {
        $this->own($request, $refill);
        $refill->delete();

        return back()->with('success', __('refill.deleted'));
    }

    /** "اطلبهم دلوقتي": يحط الأدوية في السلة بالكميات المحفوظة (اللينك ده بيوصل في رسالة التذكير) */
    public function reorder(Request $request, Cart $cart): RedirectResponse
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));
        $reminders = $request->user()->refillReminders()->with('product')
            ->when($ids, fn ($q) => $q->whereKey($ids), fn ($q) => $q->where('is_active', true))->get();

        $added = 0;
        foreach ($reminders as $r) {
            $product = Product::visible()->withAvailability()->find($r->product_id);
            if ($product && $product->inStock()) {
                $cart->add($product, $r->quantity);
                $added++;
            }
        }

        return redirect()->route('store.cart')->with($added ? 'success' : 'error', $added ? __('refill.added', ['count' => $added]) : __('refill.none_available'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'interval_days' => ['required', 'integer', Rule::in(RefillReminder::INTERVALS)],
            'next_date' => ['nullable', 'date', 'after_or_equal:today', 'before:+1 year'],
        ], [], [
            'quantity' => __('orders.qty'),
            'interval_days' => __('refill.every'),
            'next_date' => __('refill.next_date'),
        ]);
        $data['next_date'] = isset($data['next_date']) ? \Illuminate\Support\Carbon::parse($data['next_date'])->startOfDay() : today()->addDays((int) $data['interval_days']);

        return $data;
    }

    private function own(Request $request, RefillReminder $refill): void
    {
        abort_unless($refill->user_id === $request->user()->id, 404);
    }
}
