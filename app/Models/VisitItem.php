<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** دوا مكتوب في كشف */
class VisitItem extends Model
{
    protected $fillable = ['visit_id', 'product_id', 'product_name', 'dosage', 'frequency', 'duration', 'instructions', 'sort'];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
