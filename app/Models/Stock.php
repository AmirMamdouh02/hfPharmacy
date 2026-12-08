<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * مخزون منتج معيّن في فرع معيّن (جدول branch_product).
 */
#[Fillable(['branch_id', 'product_id', 'quantity', 'low_stock_threshold', 'expiry_date'])]
class Stock extends Pivot
{
    protected $table = 'branch_product';

    public $incrementing = true;

    protected function casts(): array
    {
        return ['expiry_date' => 'date'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** كمية أقل من أو تساوي حد التنبيه (شامل الصفر) — بيستخدمه الداشبورد */
    public function scopeLow(Builder $query): Builder
    {
        // من غير مخزون المنتجات المحذوفة
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold')->whereHas('product');
    }

    public const CONDITIONS = ['low', 'out', 'expiring', 'expired'];

    /**
     * حالات المخزون اللي بتظهر في الجرس وفلاتر المنتجات (نفس التعريف في المكانين):
     * - low: فيه كمية بس أقل من أو تساوي حد التنبيه
     * - out: الكمية صفر
     * - expiring: فيه كمية وصلاحيتها بتخلص خلال X يوم (من الإعدادات)
     * - expired: فيه كمية وصلاحيتها خلصت
     */
    public function scopeCondition(Builder $query, string $condition, ?int $branchId = null): Builder
    {
        $days = (int) Setting::get('expiry_alert_days', 60);

        $query->when($branchId !== null, fn ($q) => $q->where('branch_product.branch_id', $branchId));

        return match ($condition) {
            'low' => $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'low_stock_threshold'),
            'out' => $query->where('quantity', 0),
            'expiring' => $query->where('quantity', '>', 0)
                ->whereDate('expiry_date', '>=', today())
                ->whereDate('expiry_date', '<=', today()->addDays($days)),
            'expired' => $query->where('quantity', '>', 0)->whereDate('expiry_date', '<', today()),
            default => $query,
        };
    }
}
