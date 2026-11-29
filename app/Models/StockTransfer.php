<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تحويل مخزون بين فرعين:
 * requested (الفرع المحتاج طلب) → in_transit (الفرع المرسل بعت؛ الكمية اتخصمت منه)
 * → received (الفرع المستلم استلم؛ الكمية اتضافت له). أو rejected / cancelled.
 */
#[Fillable([
    'product_id', 'from_branch_id', 'to_branch_id', 'quantity', 'status', 'note', 'reply_note',
    'requested_by', 'sent_by', 'received_by', 'sent_at', 'received_at',
])]
class StockTransfer extends Model
{
    public const STATUS_COLORS = ['requested' => 'warning', 'in_transit' => 'info', 'received' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** الصيدلي بيشوف التحويلات اللي فرعه طرف فيها، والأدمن كله */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where(fn ($w) => $w->where('from_branch_id', $user->branch_id)->orWhere('to_branch_id', $user->branch_id));
    }

    public function getCodeAttribute(): string
    {
        return 'T-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
