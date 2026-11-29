<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\ImageField;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'title_ar', 'title_en', 'slug', 'category', 'excerpt_ar', 'excerpt_en', 'body_ar', 'body_en',
    'cover', 'author_id', 'is_published', 'published_at',
])]
class Post extends Model
{
    use HasTranslations;

    public const CATEGORIES = [
        'medicines' => 'bi-capsule',
        'chronic' => 'bi-heart-pulse',
        'mother_baby' => 'bi-balloon-heart',
        'skincare' => 'bi-droplet',
        'nutrition' => 'bi-apple',
        'tips' => 'bi-lightbulb',
    ];

    protected array $translatable = ['title', 'excerpt', 'body'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    /** المنشور فعلًا (ميعاد النشر جه) */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function isLive(): bool
    {
        return $this->is_published && $this->published_at && $this->published_at->lte(now());
    }

    public function coverUrl(): ?string
    {
        return ImageField::url($this->cover);
    }

    /** المحتوى HTML من Markdown (الـ HTML اللي جوه النص بيتشال علشان الأمان) */
    public function html(): string
    {
        return Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function summary(int $limit = 160): string
    {
        return $this->excerpt ?: Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($this->html()))), $limit);
    }

    /** دقايق القراية (200 كلمة في الدقيقة) */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->html()), 0, 'ابتثجحخدذرزسشصضطظعغفقكلمنهويىةءأإآؤئ') / 200));
    }
}
