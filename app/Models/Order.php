<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'number', 'user_id', 'branch_id', 'coupon_id', 'prescription_id', 'status', 'delivery_type',
    'payment_method', 'payment_status', 'customer_name', 'customer_phone', 'shipping_address',
    'delivery_zone_id', 'delivery_zone_name', 'points_used', 'points_discount', 'points_earned', 'courier_id',
    'subtotal', 'discount', 'delivery_fee', 'total', 'notes', 'delivered_at',
])]
class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];

    /** لون Bootstrap لكل حالة */
    public const STATUS_COLORS = [
        'pending' => 'warning',
        'confirmed' => 'secondary',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'returned' => 'dark',
    ];

    public const STATUS_ICONS = [
        'pending' => 'bi-hourglass-split',
        'confirmed' => 'bi-check2-square',
        'processing' => 'bi-box-seam',
        'shipped' => 'bi-truck',
        'delivered' => 'bi-check-circle-fill',
        'cancelled' => 'bi-x-circle-fill',
        'returned' => 'bi-arrow-counterclockwise',
    ];

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'points_discount' => 'decimal:2',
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

    /** الأدمن بيشوف كل الطلبات، والصيدلي بيشوف طلبات فرعه بس */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('branch_id', $user->branch_id ?? 0);
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || ($user->branch_id && $user->branch_id === $this->branch_id);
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

    public const PAYMENT_STATUS_COLORS = ['unpaid' => 'secondary', 'paid' => 'success', 'refund_pending' => 'danger', 'refunded' => 'dark'];

    /** النقاط المستخدمة في الطلب ده رجعت للعميل قبل كده؟ */
    public function loyaltyRefunded(): bool
    {
        return LoyaltyTransaction::where('order_id', $this->id)->where('type', 'refund')->exists();
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    /** طلب أونلاين لسه ما اتدفعش (والعميل يقدر يدفع أو يحوّل لكاش) */
    public function awaitingOnlinePayment(): bool
    {
        return $this->payment_method === 'online' && $this->payment_status === 'unpaid' && $this->status === 'pending';
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at');
    }
}
