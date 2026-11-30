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
        return $this->hasMany(User::class)->whereIn('role', ['manager', 'pharmacist']);
    }

    /**
     * الفرع فاتح دلوقتي؟ بيفهم "24/7" أو "09:00 - 03:00" (حتى لو بيعدّي نص الليل).
     * بيرجع null لو المواعيد مكتوبة بشكل تاني.
     *
     * @return array{open: bool, always: bool, opens: ?string, closes: ?string}|null
     */
    public function openStatus(?\Carbon\CarbonInterface $at = null): ?array
    {
        $hours = trim((string) $this->working_hours);
        if (preg_match('#^24\s*/\s*7$|^24\s*(h|hours|ساعة)$#iu', $hours)) {
            return ['open' => true, 'always' => true, 'opens' => null, 'closes' => null];
        }
        if (! preg_match('/^(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})$/u', $hours, $m)) {
            return null;
        }

        $now = ($at ?? now())->copy()->setTimezone(config('app.timezone'));
        $mins = $now->hour * 60 + $now->minute;
        $open = (int) $m[1] * 60 + (int) $m[2];
        $close = (int) $m[3] * 60 + (int) $m[4];
        $isOpen = $close > $open ? ($mins >= $open && $mins < $close) : ($mins >= $open || $mins < $close);

        return [
            'open' => $isOpen,
            'always' => false,
            'opens' => sprintf('%02d:%s', $m[1], $m[2]),
            'closes' => sprintf('%02d:%s', $m[3], $m[4]),
        ];
    }

    public function mapUrl(): ?string
    {
        return $this->latitude && $this->longitude
            ? 'https://www.google.com/maps/dir/?api=1&destination='.$this->latitude.','.$this->longitude
            : null;
    }

    public function zones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class)->orderBy('sort_order')->orderBy('id');
    }
}
