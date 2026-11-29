<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** تذكير بدوا شهري (أو كل N يوم) */
#[Fillable(['user_id', 'product_id', 'quantity', 'interval_days', 'next_date', 'is_active', 'last_notified_for'])]
class RefillReminder extends Model
{
    public const INTERVALS = [7, 14, 30, 60, 90];

    protected function casts(): array
    {
        return ['next_date' => 'date', 'last_notified_for' => 'date', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** فاضل كام يوم على الميعاد (سالب = فات) */
    public function daysLeft(): int
    {
        return (int) today()->diffInDays($this->next_date, false);
    }
}
