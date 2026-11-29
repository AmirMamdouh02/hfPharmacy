<?php

namespace App\Support;

/**
 * قائمة المقارنة: أرقام المنتجات (لحد 4) محفوظة في الجلسة، فبتشتغل للزوار والعملاء.
 */
class Compare
{
    public const MAX = 4;

    private const KEY = 'compare';

    /** @return list<int> */
    public static function ids(): array
    {
        return array_values(array_map('intval', (array) session(self::KEY, [])));
    }

    public static function has(int $productId): bool
    {
        return in_array($productId, static::ids(), true);
    }

    /** بيضيف أو يشيل المنتج. بيرجع null لو القائمة مليانة. */
    public static function toggle(int $productId): ?bool
    {
        $ids = static::ids();

        if (in_array($productId, $ids, true)) {
            static::put(array_diff($ids, [$productId]));

            return false;
        }

        if (count($ids) >= self::MAX) {
            return null;
        }

        static::put([...$ids, $productId]);

        return true;
    }

    /** @param  array<int>  $ids */
    public static function put(array $ids): void
    {
        session([self::KEY => array_slice(array_values(array_unique($ids)), 0, self::MAX)]);
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * شكل مختصر للمنتجات (لشريط المقارنة اللي تحت). المنتجات اللي اتشالت من المتجر بتتشال من القائمة.
     *
     * @return list<array{id:int,name:string,image:?string,icon:string}>
     */
    public static function items(): array
    {
        $ids = static::ids();
        if (! $ids) {
            return [];
        }

        $products = \App\Models\Product::visible()->whereKey($ids)->with('category.parent')->get()->keyBy('id');
        if ($products->count() !== count($ids)) {
            static::put(array_filter($ids, fn ($id) => $products->has($id)));
        }

        return collect($ids)->filter(fn ($id) => $products->has($id))->map(fn ($id) => [
            'id' => $id,
            'name' => $products[$id]->name,
            'image' => $products[$id]->image_url,
            'icon' => $products[$id]->category->icon ?? $products[$id]->category->parent?->icon ?? 'bi-capsule',
        ])->values()->all();
    }
}
