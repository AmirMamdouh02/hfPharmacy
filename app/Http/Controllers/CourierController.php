<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** صفحة المندوب على الموبايل: طلباته، والعميل، والخريطة، وزرارين (استلمت / وصّلت) */
class CourierController extends Controller
{
    public function home(Request $request): View
    {
        $user = $request->user();
        $base = fn () => $user->deliveries()->with(['branch', 'items']);

        return view('courier.home', [
            'active' => $base()->whereIn('status', ['confirmed', 'processing', 'shipped'])
                ->orderByRaw("FIELD(status, 'shipped', 'processing', 'confirmed')")->oldest()->get(),
            'doneToday' => $base()->where('status', 'delivered')->whereDate('delivered_at', today())->latest('delivered_at')->get(),
        ]);
    }

    public function pickup(Request $request, Order $order, OrderStatusService $status): RedirectResponse
    {
        $this->own($request, $order);
        // لو لسه "اتأكد" نعدّيه على "بيتجهز" الأول
        if ($order->status === 'confirmed') {
            $order = $status->transition($order, 'processing', $request->user());
        }
        $status->transition($order, 'shipped', $request->user(), __('courier.note_pickup'));

        return back()->with('success', __('courier.picked', ['number' => $order->number]));
    }

    public function delivered(Request $request, Order $order, OrderStatusService $status): RedirectResponse
    {
        $this->own($request, $order);
        $status->transition($order, 'delivered', $request->user(), __('courier.note_delivered'));

        return back()->with('success', __('courier.done', ['number' => $order->number]));
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->courier_id === $request->user()->id, 404);
    }
}
