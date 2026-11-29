<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** منطقة توصيل تابعة لفرع، وليها سعر توصيل خاص بيها */
#[Fillable(['branch_id', 'name_ar', 'name_en', 'fee', 'is_active', 'sort_order'])]
class DeliveryZone extends Model
{
    use HasTranslations;

    protected array $translatable = ['name'];

    protected function casts(): array
    {
        return ['fee' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
