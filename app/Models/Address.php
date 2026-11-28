<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'label', 'recipient_name', 'phone', 'city', 'area', 'street', 'building',
    'floor', 'apartment', 'landmark', 'latitude', 'longitude', 'is_default',
])]
class Address extends Model
{
    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** العنوان كسطر واحد (بيتنسخ في الطلب) */
    public function toLine(): string
    {
        return collect([
            $this->street,
            $this->building ? "عمارة {$this->building}" : null,
            $this->floor ? "دور {$this->floor}" : null,
            $this->apartment ? "شقة {$this->apartment}" : null,
            $this->area,
            $this->city,
            $this->landmark,
        ])->filter()->implode('، ');
    }
}
