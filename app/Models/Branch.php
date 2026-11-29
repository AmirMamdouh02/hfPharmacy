<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name_ar', 'name_en', 'slug', 'city_ar', 'city_en', 'address_ar', 'address_en',
    'phone', 'whatsapp', 'latitude', 'longitude', 'working_hours', 'delivery_fee', 'is_active',
])]
class Branch extends Model
{
    use HasTranslations;

    protected array $translatable = ['name', 'city', 'address'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'delivery_fee' => 'decimal:2'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->using(Stock::class)
            ->withPivot(['id', 'quantity', 'low_stock_threshold', 'expiry_date'])
            ->withTimestamps();
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function pharmacists(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'pharmacist');
    }

    public function zones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class)->orderBy('sort_order')->orderBy('id');
    }
}
