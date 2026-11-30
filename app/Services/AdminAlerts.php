<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * تنبيهات جرس الهيدر: حاجات محتاجة تدخّل دلوقتي، بتتحسب من البيانات الحقيقية.
 * الصيدلي بيشوف تنبيهات فرعه بس.
 */
class AdminAlerts
{
    /** الطلب أو الروشتة بيبقى "متأخر" بعد الوقت ده */
    public const URGENT_AFTER_MINUTES = 60;

    public function __construct(private readonly User $user) {}

    /**
     * @return Collection<int, array{key:string, icon:string, color:string, count:int, text:string, url:string, urgent:bool}>
     */
    public function all(): Collection
    {
        $branchId = $this->user->isAdmin() ? null : (int) ($this->user->branch_id ?? 0);
        $scope = fn ($q, string $col = 'branch_id') => $branchId === null ? $q : $q->where($col, $branchId);
        $late = now()->subMinutes(self::URGENT_AFTER_MINUTES);
        $alerts = collect();

        // ===== طلبات مستنية تأكيد =====
        $pending = $scope(Order::where('status', 'pending'));
        $pendingCount = (clone $pending)->count();
        if ($pendingCount) {
            $lateCount = (clone $pending)->where('created_at', '<', $late)->count();
            $alerts->push($this->item('orders_pending', 'bi-cart-check', 'warning', $pendingCount,
                route('admin.orders.index', ['status' => 'pending']), $lateCount > 0,
                $lateCount ? __('alerts.late', ['count' => $lateCount]) : null));
        }

        // ===== روشتات مستنية مراجعة (الصيدلي: فرعه + اللي ملهاش فرع) =====
        $rx = Prescription::visibleTo($this->user)->whereIn('status', ['pending', 'reviewing']);
        $rxCount = (clone $rx)->count();
        if ($rxCount) {
            $lateRx = (clone $rx)->where('created_at', '<', $late)->count();
            $alerts->push($this->item('prescriptions', 'bi-file-earmark-medical', 'info', $rxCount,
                route('admin.prescriptions.index', ['status' => 'pending']), $lateRx > 0,
                $lateRx ? __('alerts.late', ['count' => $lateRx]) : null));
        }

        // ===== استشارات جديدة مستنية رد =====
        $consult = \App\Models\Consultation::whereIn('status', ['new', 'in_progress']);
        $consultCount = (clone $consult)->count();
        if ($consultCount) {
            $lateConsult = (clone $consult)->where('created_at', '<', $late)->count();
            $alerts->push($this->item('consultations', 'bi-chat-heart', 'primary', $consultCount,
                route('admin.consultations.index', ['status' => 'new']), $lateConsult > 0,
                $lateConsult ? __('alerts.late', ['count' => $lateConsult]) : null));
        }

        // ===== تحويلات مخزون مستنية الفرع ده (يبعت أو يستلم) =====
        $toSend = \App\Models\StockTransfer::where('status', 'requested')->when($branchId !== null, fn ($q) => $q->where('from_branch_id', $branchId))->count();
        $toReceive = \App\Models\StockTransfer::where('status', 'in_transit')->when($branchId !== null, fn ($q) => $q->where('to_branch_id', $branchId))->count();
        if ($toSend) {
            $alerts->push($this->item('transfers_to_send', 'bi-box-arrow-up', 'warning', $toSend, route('admin.transfers.index', ['status' => 'requested'])));
        }
        if ($toReceive) {
            $alerts->push($this->item('transfers_to_receive', 'bi-box-arrow-in-down', 'info', $toReceive, route('admin.transfers.index', ['status' => 'in_transit'])));
        }

        // ===== عملاء مستنيين منتجات خلصت =====
        $waitingProducts = \App\Models\StockAlert::whereNull('notified_at')->distinct()->count('product_id');
        if ($waitingProducts) {
            $alerts->push($this->item('stock_waiting', 'bi-bell', 'info', $waitingProducts,
                route('admin.products.index', ['stock' => 'out'])));
        }

        // ===== مخزون (عدد المنتجات، مش عدد صفوف الفروع) =====
        $products = fn (string $condition) => Stock::query()
            ->condition($condition, $branchId)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->distinct()->count('product_id');

        $stockAlerts = [
            // [الحالة, المفتاح, الأيقونة, اللون, عاجل؟]
            ['expired', 'expired', 'bi-calendar-x', 'danger', true],
            ['out', 'out_of_stock', 'bi-x-octagon', 'danger', true],
            ['low', 'low_stock', 'bi-exclamation-triangle', 'warning', false],
            ['expiring', 'expiring', 'bi-calendar-event', 'warning', false],
        ];

        foreach ($stockAlerts as [$condition, $key, $icon, $color, $urgent]) {
            if ($count = $products($condition)) {
                $sub = match (true) {
                    $condition === 'expiring' => __('alerts.within_days', ['days' => (int) Setting::get('expiry_alert_days', 60)]),
                    $branchId === null => __('alerts.in_some_branch'),
                    default => null,
                };
                $alerts->push($this->item($key, $icon, $color, $count,
                    route('admin.products.index', ['stock' => $condition]), $urgent, $sub));
            }
        }

        // ===== للأدمن بس =====
        if ($this->user->isAdmin()) {
            $noBranch = User::whereIn('role', ['manager', 'pharmacist'])->where('is_active', true)->whereNull('branch_id')->count();
            if ($noBranch) {
                $alerts->push($this->item('staff_no_branch', 'bi-person-exclamation', 'secondary', $noBranch,
                    route('admin.staff.index', ['role' => 'pharmacist'])));
            }

            $coupons = Coupon::where('is_active', true)->whereBetween('expires_at', [now(), now()->addDays(3)])->count();
            if ($coupons) {
                $alerts->push($this->item('coupons_expiring', 'bi-ticket-perforated', 'secondary', $coupons,
                    route('admin.coupons.index', ['state' => 'active'])));
            }
        }

        // العاجل الأول
        return $alerts->sortByDesc('urgent')->values();
    }

    /** للـ polling: الشكل اللي الجافاسكريبت بيستخدمه */
    public function toArray(): array
    {
        $alerts = $this->all();

        return [
            'count' => $alerts->count(),
            'urgent' => $alerts->where('urgent', true)->count(),
            'items' => $alerts->all(),
        ];
    }

    private function item(string $key, string $icon, string $color, int $count, string $url, bool $urgent = false, ?string $sub = null): array
    {
        return [
            'key' => $key,
            'icon' => $icon,
            'color' => $color,
            'count' => $count,
            'text' => __('alerts.'.$key, ['count' => $count]),
            'sub' => $sub,
            'url' => $url,
            'urgent' => $urgent,
        ];
    }
}
