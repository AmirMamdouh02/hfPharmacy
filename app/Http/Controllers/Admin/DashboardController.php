<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Prescription;
use App\Models\Stock;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** الطلبات اللي بتتحسب في الإيرادات */
    private const REVENUE_STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];

    public function index(): View
    {
        $now = now();

        return view('admin.dashboard', [
            'stats' => $this->stats($now),
            'chart' => $this->chart($now),
            'salesByCategory' => $this->salesByCategory($now),
            'recentOrders' => Order::with('branch')->latest()->limit(6)->get(),
            'topProducts' => $this->topProducts($now),
            'lowStock' => Stock::low()->with(['product', 'branch'])->orderBy('quantity')->limit(5)->get(),
            'lowStockCount' => Stock::low()->count(),
            'activity' => $this->activity(),
        ]);
    }

    private function stats(Carbon $now): array
    {
        $ordersToday = Order::whereDate('created_at', $now)->count();
        $ordersYesterday = Order::whereDate('created_at', $now->copy()->subDay())->count();

        $revenue = fn (Carbon $from, Carbon $to) => (float) Order::whereIn('status', self::REVENUE_STATUSES)
            ->whereBetween('created_at', [$from, $to])->sum('total');

        // الشهر الحالي لحد النهارده مقارنة بنفس الفترة من الشهر اللي فات
        $revenueMonth = $revenue($now->copy()->startOfMonth(), $now);
        $revenueLastMonth = $revenue(
            $now->copy()->subMonthNoOverflow()->startOfMonth(),
            $now->copy()->subMonthNoOverflow()
        );

        $customers = User::where('role', 'customer');
        $newThisMonth = (clone $customers)->where('created_at', '>=', $now->copy()->startOfMonth())->count();
        $newLastMonth = (clone $customers)->whereBetween('created_at', [
            $now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow(),
        ])->count();

        return [
            'orders_today' => $ordersToday,
            'orders_change' => $this->percentChange($ordersToday, $ordersYesterday),
            'revenue_month' => $revenueMonth,
            'revenue_change' => $this->percentChange($revenueMonth, $revenueLastMonth),
            'customers' => $customers->count(),
            'customers_new' => $newThisMonth,
            'customers_change' => $this->percentChange($newThisMonth, $newLastMonth),
        ];
    }

    private function chart(Carbon $now): array
    {
        $from = $now->copy()->subDays(6)->startOfDay();

        $orders = Order::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, COUNT(*) c, SUM(CASE WHEN status IN ("'.implode('","', self::REVENUE_STATUSES).'") THEN total ELSE 0 END) r')
            ->groupBy('d')->get()->keyBy('d');

        $customers = User::where('role', 'customer')->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');

        $days = collect(range(6, 0))->map(fn ($i) => $now->copy()->subDays($i));

        return [
            'labels' => $days->map(fn ($d) => $d->translatedFormat('D d'))->values(),
            'orders' => $days->map(fn ($d) => (int) ($orders[$d->toDateString()]->c ?? 0))->values(),
            'revenue' => $days->map(fn ($d) => round(($orders[$d->toDateString()]->r ?? 0) / 1000, 1))->values(),
            'customers' => $days->map(fn ($d) => (int) ($customers[$d->toDateString()] ?? 0))->values(),
        ];
    }

    /** المبيعات حسب القسم الرئيسي (الشهر الحالي) */
    private function salesByCategory(Carbon $now): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->where('orders.created_at', '>=', $now->copy()->startOfMonth())
            ->groupBy(DB::raw('COALESCE(categories.parent_id, categories.id)'))
            ->selectRaw('COALESCE(categories.parent_id, categories.id) AS root_id, SUM(order_items.total) AS total')
            ->pluck('total', 'root_id');

        $names = Category::whereIn('id', $rows->keys())->get()->keyBy('id');

        return $rows->sortDesc()
            ->map(fn ($total, $id) => ['name' => $names[$id]->name, 'value' => round((float) $total)])
            ->values()->all();
    }

    private function topProducts(Carbon $now)
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->where('orders.created_at', '>=', $now->copy()->startOfMonth())
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) AS sold, SUM(order_items.total) AS revenue')
            ->orderByDesc('sold')
            ->limit(5)
            ->with('product.category.parent')
            ->get();
    }

    /** آخر النشاطات: طلبات + روشتات + عملاء جدد، مترتبين بالوقت */
    private function activity()
    {
        $orders = Order::whereIn('status', ['delivered', 'cancelled', 'pending'])
            ->latest('updated_at')->limit(4)->get()
            ->map(fn (Order $o) => [
                'at' => $o->updated_at,
                'color' => ['delivered' => 'success', 'cancelled' => 'danger', 'pending' => 'warning'][$o->status],
                'key' => 'act_order_'.$o->status,
                'ref' => $o->number,
            ]);

        $prescriptions = Prescription::latest()->limit(3)->get()->map(fn (Prescription $p) => [
            'at' => $p->created_at,
            'color' => 'primary',
            'key' => 'act_prescription',
            'ref' => 'RX-'.$p->id,
        ]);

        $customers = User::where('role', 'customer')->latest()->limit(2)->get()->map(fn (User $u) => [
            'at' => $u->created_at,
            'color' => 'info',
            'key' => 'act_new_customer',
            'ref' => $u->name,
        ]);

        return $orders->concat($prescriptions)->concat($customers)
            ->sortByDesc('at')->take(6)
            ->map(fn ($a) => $a + ['time' => $a['at']->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE)])
            ->values();
    }

    private function percentChange(float $current, float $previous): ?int
    {
        if ($previous == 0) {
            return null;
        }

        return (int) round(($current - $previous) / $previous * 100);
    }
}
