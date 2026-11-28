<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * عدد مرات الاستخدام بيتحسب من الطلبات نفسها (ما عدا الملغية)،
 * علشان الرقم يفضل صحيح حتى لو طلب اتلغى أو اتعدل.
 */
#[Fillable([
    'code', 'type', 'value', 'min_order_total', 'max_discount', 'usage_limit',
    'per_user_limit', 'starts_at', 'expires_at', 'is_active',
])]
class Coupon extends Model
{
    public const STATES = ['active', 'scheduled', 'expired', 'exhausted', 'inactive'];

    public const STATE_COLORS = [
        'active' => 'success',
        'scheduled' => 'info',
        'expired' => 'secondary',
        'exhausted' => 'warning',
        'inactive' => 'dark',
    ];

    /** الطلبات اللي بتتحسب استخدام للكوبون */
    public const COUNTED_STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'returned'];

    protected $attributes = [
        'is_active' => true,
        'per_user_limit' => 1,
        'min_order_total' => 0,
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_total' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function setCodeAttribute(?string $value): void
    {
        $this->attributes['code'] = $value === null ? null : strtoupper(trim($value));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function countedOrders(): HasMany
    {
        return $this->orders()->whereIn('status', self::COUNTED_STATUSES);
    }

    public function scopeWithUses(Builder $query): Builder
    {
        return $query->withCount(['countedOrders as uses']);
    }

    public function usesCount(): int
    {
        return (int) ($this->getAttribute('uses') ?? $this->countedOrders()->count());
    }

    /** الحالة الفعلية للكوبون دلوقتي */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'inactive',
            $this->starts_at && $this->starts_at->isFuture() => 'scheduled',
            $this->expires_at && $this->expires_at->isPast() => 'expired',
            $this->usage_limit && $this->usesCount() >= $this->usage_limit => 'exhausted',
            default => 'active',
        };
    }

    /** وصف قصير للخصم: "10% (بحد أقصى 100 ج.م)" أو "50 ج.م" */
    public function summary(): string
    {
        $currency = __('admin.currency');

        if ($this->type === 'percent') {
            $text = rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'%';
            if ($this->max_discount) {
                $text .= ' '.__('coupons.max_short', ['amount' => number_format((float) $this->max_discount).' '.$currency]);
            }

            return $text;
        }

        return number_format((float) $this->value).' '.$currency;
    }

    public function isValidFor(float $subtotal, ?User $user = null): bool
    {
        if ($this->state() !== 'active' || $subtotal < (float) $this->min_order_total) {
            return false;
        }

        if ($user && $this->per_user_limit) {
            $userUses = $this->countedOrders()->where('user_id', $user->id)->count();
            if ($userUses >= $this->per_user_limit) {
                return false;
            }
        }

        return true;
    }

    public function discountFor(float $subtotal, ?User $user = null): float
    {
        if (! $this->isValidFor($subtotal, $user)) {
            return 0;
        }

        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->type === 'percent' && $this->max_discount) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }
}
