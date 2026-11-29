<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** حركة نقاط (كسب / استخدام / إلغاء / استرجاع / تعديل يدوي) */
#[Fillable(['user_id', 'order_id', 'type', 'points', 'balance_after', 'note', 'created_by', 'created_at'])]
class LoyaltyTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_STYLE = [
        'earn' => ['bi-plus-circle', 'success'],
        'redeem' => ['bi-dash-circle', 'primary'],
        'reverse' => ['bi-arrow-counterclockwise', 'danger'],
        'refund' => ['bi-arrow-repeat', 'info'],
        'adjust' => ['bi-pencil', 'secondary'],
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
