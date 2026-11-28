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
}
