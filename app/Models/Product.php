<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'brand_id', 'name_ar', 'name_en', 'slug', 'sku', 'barcode',
    'description_ar', 'description_en', 'active_ingredient', 'dosage_form', 'strength', 'pack_size',
    'requires_prescription', 'price', 'sale_price', 'image', 'is_active', 'is_featured',
])]
class Product extends Model
{
    use HasTranslations, SoftDeletes;

    protected array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'requires_prescription' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /** السعر الفعلي (بعد الخصم لو موجود) */
    public function getFinalPriceAttribute(): string
    {
        return $this->sale_price ?? $this->price;
    }

    /** رابط الصورة الرئيسية (أو null) */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** شكل المنتج في أداة اختيار المنتجات (بحث الروشتات/الطلبات) — محتاج stock محمّل لفرع واحد */
    public function toPickerArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'strength' => $this->strength,
            'ingredient' => $this->active_ingredient,
            'price' => (float) $this->final_price,
            'rx' => $this->requires_prescription,
            'stock' => (int) ($this->relationLoaded('stock') ? ($this->stock->first()->quantity ?? 0) : 0),
        ];
    }

    public function isOnSale(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price < (float) $this->price;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)
            ->using(Stock::class)
            ->withPivot(['id', 'quantity', 'low_stock_threshold', 'expiry_date'])
            ->withTimestamps();
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
