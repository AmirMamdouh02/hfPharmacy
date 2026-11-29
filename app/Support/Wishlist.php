<?php

namespace App\Support;

/**
 * أرقام المنتجات اللي في مفضلة العميل الحالي.
 * بتتحسب مرة واحدة في الطلب (محفوظة في attributes بتاعة الـ request) علشان كل كارت منتج ما يعملش query.
 */
class Wishlist
{
    /** @return array<int, true> */
    public static function ids(): array
    {
        $request = request();

        if (! $request->attributes->has('wishlist_ids')) {
            $user = $request->user();
            $ids = $user && ! $user->isStaff()
                ? $user->wishlist()->pluck('products.id')->all()
                : [];
            $request->attributes->set('wishlist_ids', array_fill_keys($ids, true));
        }

        return $request->attributes->get('wishlist_ids');
    }

    public static function has(int $productId): bool
    {
        return isset(static::ids()[$productId]);
    }

    public static function forget(): void
    {
        request()->attributes->remove('wishlist_ids');
    }
}
