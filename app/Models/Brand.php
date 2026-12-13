<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name_ar', 'name_en', 'slug', 'logo', 'is_active'])]
class Brand extends Model
{
    use HasTranslations;

    protected array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getLogoUrlAttribute(): ?string
    {
        return \App\Support\ImageField::url($this->logo);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** brand_id → عدد المنتجات الظاهرة في المتجر (كاش 10 دقايق) */
    public static function visibleCounts(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('store.brand_counts', 600, fn () => Product::visible()
            ->whereNotNull('brand_id')->groupBy('brand_id')
            ->selectRaw('brand_id, COUNT(*) AS n')->pluck('n', 'brand_id')->all());
    }

    /**
     * أكتر الماركات منتجات (في أقسام معيّنة لو اتبعتت)، ومعاها products_total.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function popular(int $limit, ?iterable $categoryIds = null): \Illuminate\Support\Collection
    {
        $counts = $categoryIds === null
            ? collect(self::visibleCounts())->sortDesc()->take($limit)
            : collect(\Illuminate\Support\Facades\Cache::remember(
                'store.brand_counts.'.md5(collect($categoryIds)->sort()->implode(',').'|'.$limit), 600,
                fn () => Product::visible()->whereNotNull('brand_id')->whereIn('category_id', $categoryIds)
                    ->groupBy('brand_id')->selectRaw('brand_id, COUNT(*) AS n')
                    ->orderByDesc('n')->limit($limit)->pluck('n', 'brand_id')->all()));

        return static::whereIn('id', $counts->keys())->get()
            ->each(fn (self $b) => $b->products_total = (int) $counts[$b->id])
            ->sortByDesc('products_total')->values();
    }
}
