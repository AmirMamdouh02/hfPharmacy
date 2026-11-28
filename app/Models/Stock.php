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

    public function scopeLow(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold');
    }
}
