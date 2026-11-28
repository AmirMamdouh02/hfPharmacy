<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'number', 'user_id', 'branch_id', 'coupon_id', 'prescription_id', 'status', 'delivery_type',
    'payment_method', 'payment_status', 'customer_name', 'customer_phone', 'shipping_address',
    'subtotal', 'discount', 'delivery_fee', 'total', 'notes', 'delivered_at',
])]
class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // رقم مؤقت وقت الإنشاء، وبعدها بيتحول لـ HF-000123 حسب الـ id
        static::creating(function (Order $order) {
            $order->number ??= 'TMP-'.uniqid();
        });

        static::created(function (Order $order) {
            if (str_starts_with($order->number, 'TMP-')) {
                $order->updateQuietly(['number' => 'HF-'.str_pad($order->id, 6, '0', STR_PAD_LEFT)]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at');
    }
}
