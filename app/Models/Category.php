<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'name_ar', 'name_en', 'slug', 'icon', 'image', 'sort_order', 'points_per_egp', 'is_active'])]
class Category extends Model
{
    use HasTranslations;

    protected array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'points_per_egp' => 'decimal:2'];
    }

    public function getImageUrlAttribute(): ?string
    {
        return \App\Support\ImageField::url($this->image);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** عدد المنتجات الظاهرة في كل قسم [category_id => n]، متخزّن 10 دقايق */
    public static function visibleProductCounts(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('store.category_counts', 600, fn () => Product::visible()
            ->groupBy('category_id')->selectRaw('category_id, COUNT(*) AS n')->pluck('n', 'category_id')
            ->map(fn ($n) => (int) $n)->all());
    }
}
