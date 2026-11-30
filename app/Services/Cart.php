<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * سلة المشتريات في الـ session (شغالة للزوار من غير تسجيل دخول).
 * بنخزن [product_id => quantity] بس، والأسعار والتوفر بتتحسب كل مرة من قاعدة البيانات
 * علشان لو السعر أو المخزون اتغير، السلة تعرض الحقيقة.
 */
class Cart
{
    private const KEY = 'cart';

    public const MAX_PER_LINE = 20;

    public function __construct(private readonly Session $session) {}

    /** @return array<int, int> */
    public function raw(): array
    {
        return array_map('intval', (array) $this->session->get(self::KEY, []));
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /**
     * يضيف كمية. بيرجع الكمية النهائية للسطر (ممكن تبقى أقل من المطلوب لو المخزون مش كفاية).
     */
    public function add(Product $product, int $qty = 1): int
    {
        $current = $this->raw()[$product->id] ?? 0;

        return $this->set($product, $current + max(1, $qty));
    }

    public function set(Product $product, int $qty): int
    {
        $items = $this->raw();
        $qty = min(max(0, $qty), $this->limitFor($product));

        if ($qty <= 0) {
            unset($items[$product->id]);
        } else {
            $items[$product->id] = $qty;
        }

        $this->session->put(self::KEY, $items);

        return $qty;
    }

    public function remove(int $productId): void
    {
        $items = $this->raw();
        unset($items[$productId]);
        $this->session->put(self::KEY, $items);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    public function limitFor(Product $product): int
    {
        return min(self::MAX_PER_LINE, $product->availableQty());
    }

    /**
     * السطور بالأسعار الحالية. المنتجات اللي اتوقفت أو خلصت بتتشال من السلة تلقائيًا،
     * والكميات بتتظبط على المتاح، والتغييرات بترجع في notices.
     *
     * @return array{lines: Collection, subtotal: float, savings: float, count: int, has_rx: bool, notices: array}
     */
    public function summary(): array
    {
        $raw = $this->raw();
        $notices = [];

        $products = Product::visible()->withAvailability()
            ->with(['category.parent', 'brand'])
            ->whereIn('id', array_keys($raw))
            ->get()->keyBy('id');

        // أسماء المنتجات اللي اتشالت (حتى لو متوقفة أو محذوفة) علشان رسالة واضحة للعميل
        $missingNames = Product::withTrashed()->whereIn('id', array_diff(array_keys($raw), $products->keys()->all()))
            ->get()->mapWithKeys(fn (Product $p) => [$p->id => $p->name]);

        $lines = collect();
        foreach ($raw as $id => $qty) {
            $product = $products[$id] ?? null;

            if (! $product || ! $product->inStock()) {
                $name = $product?->name ?? $missingNames[$id] ?? null;
                $notices[] = $name
                    ? __('store.cart_removed_unavailable', ['name' => $name])
                    : __('store.cart_removed_unknown');
                $this->remove($id);

                continue;
            }

            $limit = $this->limitFor($product);
            if ($qty > $limit) {
                $notices[] = __('store.cart_qty_reduced', ['name' => $product->name, 'qty' => $limit]);
                $qty = $this->set($product, $limit);
            }

            $price = (float) $product->final_price;
            $lines->push((object) [
                'product' => $product,
                'qty' => $qty,
                'price' => $price,
                'total' => $price * $qty,
                'saving' => $product->isOnSale() ? ((float) $product->price - $price) * $qty : 0,
                'limit' => $limit,
            ]);
        }

        return [
            'lines' => $lines,
            'subtotal' => (float) $lines->sum('total'),
            'savings' => (float) $lines->sum('saving'),
            // أساس نقاط الولاء: كل منتج بنسبة قسمه
            'points_base' => \App\Services\Loyalty::weightedBase($lines->map(fn ($l) => [$l->product, $l->total])),
            'count' => (int) $lines->sum('qty'),
            'has_rx' => $lines->contains(fn ($l) => $l->product->requires_prescription),
            'notices' => $notices,
        ];
    }
}
