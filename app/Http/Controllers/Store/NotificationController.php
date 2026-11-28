<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Support\CustomerNotificationView;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $page = $user->notifications()->latest()->paginate(15);
        $items = $page->getCollection()->map(fn ($n) => CustomerNotificationView::present($n));

        // اللي ظهر في الصفحة يتعلّم مقروء
        $user->unreadNotifications()->whereIn('id', $page->pluck('id'))->update(['read_at' => now()]);

        return view('store.account.notifications', ['page' => $page, 'items' => $items]);
    }

    /** فتح إشعار: يتعلّم مقروء ويروح للصفحة المرتبطة بيه */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect(CustomerNotificationView::present($notification)->url);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
