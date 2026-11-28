<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Slug
{
    /**
     * slug فريد للموديل: panadol-extra، ولو موجود panadol-extra-2 ... إلخ.
     *
     * @param  class-string<Model>  $model
     */
    public static function unique(string $model, string $name, ?int $ignoreId = null, string $fallback = 'item'): string
    {
        $base = Str::slug($name) ?: $fallback;
        $slug = $base;
        $i = 2;

        $query = fn () => in_array(SoftDeletes::class, class_uses_recursive($model), true)
            ? $model::withTrashed()
            : $model::query();

        while ($query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
