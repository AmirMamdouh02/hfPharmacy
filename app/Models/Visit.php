<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** كشف دكتور: بيانات المريض والتشخيص والعلاج (الروشتة) */
class Visit extends Model
{
    protected $fillable = [
        'doctor_id', 'branch_id', 'user_id', 'patient_name', 'patient_phone', 'patient_age', 'patient_gender',
        'visit_date', 'diagnosis', 'notes', 'follow_up_date',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'follow_up_date' => 'date',
            'patient_age' => 'integer',
        ];
    }

    /** رقم الكشف: V-000012 */
    public function getNumberAttribute(): string
    {
        return 'V-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** حساب العميل في المتجر (لو الموبايل متسجل) */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(VisitItem::class)->orderBy('sort')->orderBy('id');
    }

    /** بحث بالاسم أو الموبايل أو رقم الكشف */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        if (preg_match('/^V-?0*(\d+)$/i', $term, $m)) {
            return $q->whereKey((int) $m[1]);
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $q->where(fn ($w) => $w->where('patient_name', 'like', $like)->orWhere('patient_phone', 'like', $like));
    }

    public function scopeBetween(Builder $q, ?string $from, ?string $to): Builder
    {
        return $q->when($from, fn ($w) => $w->whereDate('visit_date', '>=', $from))
            ->when($to, fn ($w) => $w->whereDate('visit_date', '<=', $to));
    }
}
