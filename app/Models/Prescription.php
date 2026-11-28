<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * صورة الروشتة بيانات طبية حساسة: بتتخزن على الـ disk الخاص (local)
 * ومش بتتعرض غير من خلال روت محمي بصلاحيات.
 */
#[Fillable([
    'user_id', 'branch_id', 'image', 'customer_notes', 'status',
    'reviewed_by', 'pharmacist_notes', 'reviewed_at',
])]
class Prescription extends Model
{
    public const DISK = 'local';

    public const STATUSES = ['pending', 'reviewing', 'approved', 'rejected', 'converted'];

    public const STATUS_COLORS = [
        'pending' => 'warning',
        'reviewing' => 'info',
        'approved' => 'primary',
        'rejected' => 'danger',
        'converted' => 'success',
    ];

    public const STATUS_ICONS = [
        'pending' => 'bi-hourglass-split',
        'reviewing' => 'bi-eye',
        'approved' => 'bi-check2-circle',
        'rejected' => 'bi-x-circle',
        'converted' => 'bi-cart-check',
    ];

    /** الانتقالات المسموحة (التحويل لطلب بيتم من فورم منفصل) */
    public const TRANSITIONS = [
        'pending' => ['reviewing', 'approved', 'rejected'],
        'reviewing' => ['approved', 'rejected'],
        'approved' => ['rejected'],
        'rejected' => [],
        'converted' => [],
    ];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    public function getCodeAttribute(): string
    {
        return 'RX-'.$this->id;
    }

    public function canConvert(): bool
    {
        return in_array($this->status, ['reviewing', 'approved'], true);
    }

    /** الأدمن كله، والصيدلي: روشتات فرعه + الروشتات اللي لسه ما اتحددلهاش فرع */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('branch_id', $user->branch_id ?? 0)->orWhereNull('branch_id'));
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin()
            || $this->branch_id === null
            || ($user->branch_id && $user->branch_id === $this->branch_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }
}
