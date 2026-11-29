<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'provider', 'reference', 'amount', 'currency', 'status', 'intention_id',
    'provider_order_id', 'transaction_id', 'method_detail', 'failure_reason', 'payload', 'paid_at', 'refunded_at',
])]
class Payment extends Model
{
    public const STATUS_COLORS = ['pending' => 'warning', 'paid' => 'success', 'failed' => 'danger', 'refunded' => 'secondary'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** المبلغ بالقروش زي ما Paymob عايزه */
    public function amountCents(): int
    {
        return (int) round((float) $this->amount * 100);
    }
}
