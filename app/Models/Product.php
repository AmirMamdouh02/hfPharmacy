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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'brand_id', 'name_ar', 'name_en', 'slug', 'sku', 'barcode',
    'description_ar', 'description_en', 'description_auto', 'active_ingredient', 'fda_query', 'eg_drug_id', 'eg_data', 'eg_synced_at', 'official_price', 'eg_hash', 'dosage_form', 'strength', 'pack_size',
    'requires_prescription', 'price', 'sale_price', 'sale_ends_at', 'image', 'is_active', 'is_featured',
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
            'sale_ends_at' => 'datetime',
            'requires_prescription' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'eg_data' => 'array',
            'eg_synced_at' => 'datetime',
            'official_price' => 'decimal:2',
            'description_auto' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // الأدمن عدّل الوصف بإيده → ما يتكتبش فوقه تاني من الدليل
        static::saving(function (Product $p) {
            if ($p->exists && $p->isDirty(['description_ar', 'description_en']) && ! $p->isDirty('description_auto')) {
                $p->description_auto = false;
            }
        });
    }

    /** السعر الرسمي في مصر (من دليل الأدوية، لو المنتج مربوط) */
    public function officialPrice(): ?float
    {
        $p = $this->official_price ?? ($this->eg_data['price'] ?? null);

        return $p ? (float) $p : null;
    }

    /** استخدامات الدوا بالعربي من دليل الأدوية (نقط) */
    public function egUses(): array
    {
        return \App\Services\DrugInfo\EgDrugs::usesList($this->eg_data['uses'] ?? null);
    }

    /** السعر الفعلي (بعد الخصم لو موجود) */
    public function getFinalPriceAttribute(): string
    {
        return $this->isOnSale() ? $this->sale_price : $this->price;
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
        return $this->sale_price !== null && (float) $this->sale_price < (float) $this->price
            && ($this->sale_ends_at === null || $this->sale_ends_at->isFuture());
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

    /** عليها خصم شغال دلوقتي (لو ليه ميعاد انتهاء، لسه ما جاش) */
    public function scopeOnSale(Builder $query): Builder
    {
        return $query->whereNotNull('products.sale_price')->whereColumn('products.sale_price', '<', 'products.price')
            ->where(fn ($q) => $q->whereNull('products.sale_ends_at')->orWhere('products.sale_ends_at', '>', now()));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** المنتجات اللي تظهر في المتجر: مفعّلة + قسمها مفعّل (+ الأب) + الماركة مفعّلة أو مفيش */
    public function scopeVisible(Builder $query): Builder
    {
        // WHERE IN على جداول صغيرة (أقسام وماركات) بدل whereHas: أسرع بكتير على 27 ألف منتج
        $categories = DB::table('categories as vc')->leftJoin('categories as vp', 'vp.id', '=', 'vc.parent_id')
            ->where('vc.is_active', true)
            ->where(fn ($p) => $p->whereNull('vc.parent_id')->orWhere('vp.is_active', true))
            ->select('vc.id');

        return $query->where('products.is_active', true)
            ->whereIn('products.category_id', $categories)
            ->where(fn ($b) => $b->whereNull('products.brand_id')
                ->orWhereIn('products.brand_id', DB::table('brands')->where('is_active', true)->select('id')));
    }

    /**
     * ترتيب القوايم من غير ما نحسب subquery لكل منتج: بنعمل join على جدول مجمّع صغير
     * (المخزون المتاح av.qty، والمبيعات sd.sold) ونرتّب بيه.
     */
    public function scopeJoinListingStats(Builder $query, bool $withSold = false): Builder
    {
        $avail = DB::table('branch_product')
            ->join('branches', 'branches.id', '=', 'branch_product.branch_id')
            ->where('branches.is_active', true)
            ->where(fn ($e) => $e->whereNull('branch_product.expiry_date')->orWhereDate('branch_product.expiry_date', '>=', today()))
            ->groupBy('branch_product.product_id')
            ->selectRaw('branch_product.product_id AS pid, MAX(branch_product.quantity) AS qty');
        $query->leftJoinSub($avail, 'av', 'av.pid', '=', 'products.id');

        if ($withSold) {
            $sold = DB::table('order_items')->groupBy('product_id')->selectRaw('product_id AS pid, SUM(quantity) AS sold');
            $query->leftJoinSub($sold, 'sd', 'sd.pid', '=', 'products.id');
        }

        return $query;
    }

    /**
     * أقصى كمية متاحة للطلب = أكبر مخزون في فرع واحد شغال
     * (الطلب بيتجهز من فرع واحد). بيتحسب كـ عمود available_qty.
     */
    public function scopeWithAvailability(Builder $query): Builder
    {
        return $query->withMax(['stock as available_qty' => fn ($s) => $s
            ->whereHas('branch', fn ($b) => $b->where('is_active', true))
            ->where(fn ($e) => $e->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today())),
        ], 'quantity');
    }

    public function availableQty(): int
    {
        if (! array_key_exists('available_qty', $this->attributes)) {
            $this->attributes['available_qty'] = $this->stock()
                ->whereHas('branch', fn ($b) => $b->where('is_active', true))
                ->where(fn ($e) => $e->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
                ->max('quantity');
        }

        return (int) ($this->attributes['available_qty'] ?? 0);
    }

    public function inStock(): bool
    {
        return $this->availableQty() > 0;
    }

    public function discountPercent(): ?int
    {
        return $this->isOnSale() ? (int) round((1 - (float) $this->sale_price / (float) $this->price) * 100) : null;
    }

    /** "اتشرى معاه": منتجات الصيدلي اختارها للمنتج ده */
    public function suggestions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_suggestions', 'product_id', 'suggested_id')
            ->withPivot('sort')->orderByPivot('sort');
    }

    public function stockAlerts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StockAlert::class);
    }
}
