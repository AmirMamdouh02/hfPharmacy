<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** مشكلة صحية في "الدليل حسب المشكلة" (برد، بشرة دهنية، تساقط شعر...) */
#[Fillable([
    'slug', 'name_ar', 'name_en', 'icon', 'summary_ar', 'summary_en', 'body_ar', 'body_en',
    'post_category', 'sort_order', 'is_active',
])]
class HealthConcern extends Model
{
    use HasTranslations;

    /** أيقونات جاهزة يختار منها الأدمن */
    public const ICONS = [
        'bi-thermometer-half', 'bi-lungs', 'bi-droplet-half', 'bi-droplet', 'bi-sun', 'bi-scissors',
        'bi-balloon-heart', 'bi-shield-plus', 'bi-heart-pulse', 'bi-activity', 'bi-capsule', 'bi-bandaid',
        'bi-emoji-dizzy', 'bi-moon-stars', 'bi-eye', 'bi-person-standing', 'bi-gender-female', 'bi-egg-fried',
    ];

    protected array $translatable = ['name', 'summary', 'body'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('sort')->orderByPivot('sort');
    }

    /** المقالة HTML من Markdown (الـ HTML اللي جوه النص بيتشال علشان الأمان) */
    public function html(): string
    {
        return Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function description(int $limit = 158): string
    {
        return $this->summary ?: Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($this->html()))), $limit);
    }
}
