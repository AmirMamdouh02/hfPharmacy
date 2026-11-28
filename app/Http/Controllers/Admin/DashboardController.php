<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * لوحة التحكم الرئيسية.
     *
     * TODO: البيانات دي تجريبية لحد ما نبني جداول المنتجات والطلبات والعملاء،
     * وبعدها هنستبدلها باستعلامات حقيقية من قاعدة البيانات.
     */
    public function index(): View
    {
        $stats = [
            'orders_today' => 145,
            'orders_change' => 12,
            'revenue_month' => 264350,
            'revenue_change' => 8,
            'customers' => 1244,
            'customers_change' => -3,
            'low_stock' => 18,
        ];

        // آخر 7 أيام للرسم البياني
        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i));
        $chart = [
            'labels' => $days->map(fn ($d) => $d->translatedFormat('D d'))->values(),
            'orders' => [31, 40, 28, 51, 42, 82, 56],
            'revenue' => [11, 32, 45, 32, 34, 52, 41], // بالألف جنيه
            'customers' => [15, 11, 32, 18, 9, 24, 11],
        ];

        $salesByCategory = [
            ['key' => 'cat_medicines', 'value' => 48],
            ['key' => 'cat_skincare', 'value' => 18],
            ['key' => 'cat_baby', 'value' => 14],
            ['key' => 'cat_vitamins', 'value' => 12],
            ['key' => 'cat_devices', 'value' => 8],
        ];

        $recentOrders = [
            ['id' => 2457, 'customer' => 'أحمد محمود', 'branch' => 'branch_nasr', 'total' => 640, 'status' => 'delivered'],
            ['id' => 2456, 'customer' => 'سارة علي', 'branch' => 'branch_maadi', 'total' => 1270, 'status' => 'pending'],
            ['id' => 2455, 'customer' => 'محمد حسن', 'branch' => 'branch_zayed', 'total' => 315, 'status' => 'shipped'],
            ['id' => 2454, 'customer' => 'منى إبراهيم', 'branch' => 'branch_nasr', 'total' => 2190, 'status' => 'cancelled'],
            ['id' => 2453, 'customer' => 'كريم سعيد', 'branch' => 'branch_maadi', 'total' => 865, 'status' => 'processing'],
        ];

        $topProducts = [
            ['name' => 'Panadol Extra 24 Tab', 'icon' => 'bi-capsule', 'price' => 54, 'sold' => 412],
            ['name' => 'La Roche-Posay Effaclar Gel', 'icon' => 'bi-droplet', 'price' => 890, 'sold' => 128],
            ['name' => 'Centrum Multivitamin 30', 'icon' => 'bi-heart-pulse', 'price' => 465, 'sold' => 96],
            ['name' => 'Pampers Premium Care S4', 'icon' => 'bi-balloon-heart', 'price' => 720, 'sold' => 88],
            ['name' => 'Omron M2 BP Monitor', 'icon' => 'bi-activity', 'price' => 1850, 'sold' => 34],
        ];

        $lowStock = [
            ['name' => 'Augmentin 1g 14 Tab', 'branch' => 'branch_nasr', 'qty' => 3],
            ['name' => 'Concor 5mg 30 Tab', 'branch' => 'branch_maadi', 'qty' => 5],
            ['name' => 'Insulin Mixtard 30', 'branch' => 'branch_zayed', 'qty' => 2],
            ['name' => 'Vitamin D3 5000 IU', 'branch' => 'branch_nasr', 'qty' => 6],
        ];

        $activity = [
            ['time' => ['min', 5], 'color' => 'success', 'key' => 'act_order_delivered', 'ref' => '#2457'],
            ['time' => ['min', 22], 'color' => 'primary', 'key' => 'act_prescription', 'ref' => 'RX-118'],
            ['time' => ['hour', 1], 'color' => 'warning', 'key' => 'act_low_stock', 'ref' => 'Insulin Mixtard 30'],
            ['time' => ['hour', 3], 'color' => 'info', 'key' => 'act_new_customer', 'ref' => 'كريم سعيد'],
            ['time' => ['day', 1], 'color' => 'danger', 'key' => 'act_order_cancelled', 'ref' => '#2454'],
        ];

        return view('admin.dashboard', compact(
            'stats', 'chart', 'salesByCategory', 'recentOrders', 'topProducts', 'lowStock', 'activity'
        ));
    }
}
