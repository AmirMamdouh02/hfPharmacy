<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * كل حسابات صفحة التقارير لفترة معيّنة (وفرع اختياري).
 * "المبيعات" = الطلبات غير الملغية وغير المرتجعة.
 */
class ReportService
{
    public const SALE_STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];

    public const PRESETS = ['today', '7d', '30d', 'this_month', 'last_month', 'this_year', 'custom'];

    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly ?int $branchId = null,
    ) {}

    /** يبني الفترة من preset أو من تواريخ مخصصة */
    public static function forPreset(string $preset, ?string $from = null, ?string $to = null, ?int $branchId = null): self
    {
        $now = now();

        [$start, $end] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'custom' => [
                Carbon::parse($from ?: $now->copy()->subDays(29))->startOfDay(),
                Carbon::parse($to ?: $now)->endOfDay(),
            ],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()], // 30d
        };

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return new self($start, $end, $branchId);
    }

    /** الفترة اللي قبلها بنفس الطول (للمقارنة) */
    public function previous(): self
    {
        $days = (int) $this->from->copy()->startOfDay()->diffInDays($this->to->copy()->startOfDay()) + 1;

        return new self(
            $this->from->copy()->subDays($days)->startOfDay(),
            $this->from->copy()->subDay()->endOfDay(),
            $this->branchId,
        );
    }

    // ===================== Base queries =====================

    public function orders(): Builder
    {
        return Order::query()
            ->whereBetween('orders.created_at', [$this->from, $this->to])
            ->when($this->branchId, fn ($q) => $q->where('orders.branch_id', $this->branchId));
    }

    public function sales(): Builder
    {
        return $this->orders()->whereIn('orders.status', self::SALE_STATUSES);
    }

    private function saleItems(): Builder
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$this->from, $this->to])
            ->whereIn('orders.status', self::SALE_STATUSES)
            ->when($this->branchId, fn ($q) => $q->where('orders.branch_id', $this->branchId));
    }

    // ===================== Sections =====================

    public function kpis(): array
    {
        $sales = $this->sales()->selectRaw('COUNT(*) c, COALESCE(SUM(total),0) revenue, COALESCE(SUM(discount),0) discount, COALESCE(SUM(delivery_fee),0) delivery')->first();
        $all = $this->orders()->count();
        $cancelled = $this->orders()->whereIn('status', ['cancelled', 'returned'])->count();

        $newCustomers = User::where('role', 'customer')->whereBetween('created_at', [$this->from, $this->to])->count();
        $buyers = $this->sales()->distinct('user_id')->count('user_id');

        return [
            'revenue' => (float) $sales->revenue,
            'orders' => (int) $sales->c,
            'avg_order' => $sales->c ? (float) $sales->revenue / $sales->c : 0,
            'items' => (int) $this->saleItems()->sum('order_items.quantity'),
            'discount' => (float) $sales->discount,
            'delivery' => (float) $sales->delivery,
            'cancel_rate' => $all ? round($cancelled / $all * 100, 1) : 0,
            'cancelled' => $cancelled,
            'buyers' => $buyers,
            'new_customers' => $newCustomers,
        ];
    }

    /** نسبة التغيير لكل رقم مقارنة بالفترة اللي قبلها */
    public function changes(array $current): array
    {
        $prev = $this->previous()->kpis();
        $pct = fn ($a, $b) => $b == 0 ? null : (int) round(($a - $b) / $b * 100);

        return collect(['revenue', 'orders', 'avg_order', 'items', 'buyers', 'new_customers'])
            ->mapWithKeys(fn ($k) => [$k => $pct($current[$k], $prev[$k])])
            ->all();
    }

    /** المبيعات على الزمن: يومي لحد شهرين، شهري بعد كده */
    public function timeline(): array
    {
        $days = $this->from->diffInDays($this->to);
        $monthly = $days > 62;
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $rows = $this->sales()
            ->selectRaw("DATE_FORMAT(created_at, '{$format}') k, COUNT(*) c, SUM(total) r")
            ->groupBy('k')->get()->keyBy('k');

        $labels = $orders = $revenue = [];
        $cursor = $this->from->copy();
        while ($cursor->lte($this->to)) {
            $key = $monthly ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $labels[] = $monthly ? $cursor->translatedFormat('M Y') : $cursor->translatedFormat('d M');
            $orders[] = (int) ($rows[$key]->c ?? 0);
            $revenue[] = round((float) ($rows[$key]->r ?? 0), 2);
            $monthly ? $cursor->addMonthNoOverflow()->startOfMonth() : $cursor->addDay();
        }

        return compact('labels', 'orders', 'revenue', 'monthly');
    }

    public function byBranch(): Collection
    {
        $rows = $this->sales()
            ->selectRaw('branch_id, COUNT(*) c, SUM(total) r, AVG(total) a')
            ->groupBy('branch_id')->get()->keyBy('branch_id');

        return Branch::orderBy('id')
            ->when($this->branchId, fn ($q) => $q->whereKey($this->branchId))
            ->get()
            ->map(fn (Branch $b) => (object) [
                'name' => $b->name,
                'orders' => (int) ($rows[$b->id]->c ?? 0),
                'revenue' => (float) ($rows[$b->id]->r ?? 0),
                'avg' => (float) ($rows[$b->id]->a ?? 0),
            ]);
    }

    public function byCategory(): Collection
    {
        $rows = $this->saleItems()
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->groupBy(DB::raw('COALESCE(categories.parent_id, categories.id)'))
            ->selectRaw('COALESCE(categories.parent_id, categories.id) root_id, SUM(order_items.total) r, SUM(order_items.quantity) q')
            ->get();

        $names = Category::whereIn('id', $rows->pluck('root_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => (object) [
            'name' => $names[$r->root_id]->name ?? '—',
            'revenue' => (float) $r->r,
            'qty' => (int) $r->q,
        ])->sortByDesc('revenue')->values();
    }

    public function topProducts(int $limit = 10): Collection
    {
        return $this->saleItems()
            ->selectRaw('order_items.product_id, MAX(order_items.product_name) name, SUM(order_items.quantity) qty, SUM(order_items.total) revenue, COUNT(DISTINCT orders.id) orders')
            ->groupBy('order_items.product_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->with('product')
            ->get();
    }

    /** توزيع: طريقة الدفع / الاستلام / الحالة */
    public function breakdowns(): array
    {
        return [
            'payment' => $this->sales()->selectRaw('payment_method k, COUNT(*) c, SUM(total) r')->groupBy('k')->get(),
            'delivery' => $this->sales()->selectRaw('delivery_type k, COUNT(*) c, SUM(total) r')->groupBy('k')->get(),
            'status' => $this->orders()->selectRaw('status k, COUNT(*) c')->groupBy('k')->pluck('c', 'k'),
        ];
    }

    /** الطلبات حسب ساعة اليوم (يفيد في توزيع الشيفتات) */
    public function byHour(): array
    {
        $rows = $this->sales()->selectRaw('HOUR(created_at) h, COUNT(*) c')->groupBy('h')->pluck('c', 'h');

        return collect(range(0, 23))->map(fn ($h) => (int) ($rows[$h] ?? 0))->all();
    }

    public function topCoupons(): Collection
    {
        return $this->sales()
            ->join('coupons', 'coupons.id', '=', 'orders.coupon_id')
            ->selectRaw('coupons.code, COUNT(*) c, SUM(orders.discount) d, SUM(orders.total) r')
            ->groupBy('coupons.code')
            ->orderByDesc('c')
            ->limit(5)
            ->get();
    }
}
