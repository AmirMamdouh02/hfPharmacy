<?php

namespace App\Services;

use App\Models\Category;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * نقاط الولاء:
 * - الكسب: لما الطلب يتسلّم (delivered)، على قيمة الطلب من غير التوصيل.
 *   كل منتج بيكسب حسب نسبة القسم بتاعه (أو القسم الرئيسي، أو الإعداد العام).
 * - الاستخدام: في صفحة الدفع، لحد نسبة معينة من الطلب، وبحد أدنى من النقاط.
 * - الإلغاء/المرتجع: النقاط المستخدمة بترجع، والنقاط المكتسبة من مرتجع بتتسحب.
 * كل حركة بتتسجّل في loyalty_transactions، والرصيد الحالي في users.points.
 */
class Loyalty
{
    public static function enabled(): bool
    {
        return Setting::get('loyalty_enabled', '1') === '1';
    }

    /** نقطة لكل كام جنيه */
    public static function pointsPerEgp(): float
    {
        return max(0, (float) Setting::get('loyalty_points_per_egp', 1));
    }

    /**
     * نقاط لكل جنيه في قسم معيّن: نسبة القسم، وإلا القسم الرئيسي، وإلا الإعداد العام.
     */
    public static function rateFor(?Category $category): float
    {
        if (! $category) {
            return self::pointsPerEgp();
        }
        if ($category->points_per_egp !== null) {
            return max(0, (float) $category->points_per_egp);
        }
        $parent = $category->parent_id ? $category->parent : null;
        if ($parent && $parent->points_per_egp !== null) {
            return max(0, (float) $parent->points_per_egp);
        }

        return self::pointsPerEgp();
    }

    /** نسبة القسم دي مختلفة عن الإعداد العام؟ (القسم أو أبوه متظبطلهم نسبة) */
    public static function hasCustomRate(Category $category): bool
    {
        return $category->points_per_egp !== null || ($category->parent_id && $category->parent?->points_per_egp !== null);
    }

    /** "النقاط الموزونة" لمجموعة منتجات: مجموع (المبلغ × نسبة القسم) */
    public static function weightedBase(iterable $lines): float
    {
        $sum = 0.0;
        foreach ($lines as [$product, $amount]) {
            $sum += max(0, (float) $amount) * self::rateFor($product?->category);
        }

        return $sum;
    }

    /**
     * النقاط اللي هتتكسب: الموزون × (المدفوع فعلًا ÷ إجمالي المنتجات)
     * علشان الكوبون وخصم النقاط يقللوا النقاط بنفس النسبة.
     */
    public static function pointsForBase(float $weighted, float $subtotal, float $payable): int
    {
        if (! self::enabled() || $subtotal <= 0) {
            return 0;
        }
        $ratio = min(1, max(0, $payable) / $subtotal);

        return (int) floor(round($weighted * $ratio, 4));
    }

    /** نقاط منتج واحد بسعره الحالي */
    public static function pointsForProduct(Product $product): int
    {
        return self::enabled() ? (int) floor(round((float) $product->final_price * self::rateFor($product->category), 4)) : 0;
    }

    /** قيمة النقطة بالجنيه */
    public static function pointValue(): float
    {
        return max(0, (float) Setting::get('loyalty_point_value', 0.05));
    }

    public static function minRedeem(): int
    {
        return max(1, (int) Setting::get('loyalty_min_redeem', 100));
    }

    public static function maxPercent(): int
    {
        return min(100, max(0, (int) Setting::get('loyalty_max_percent', 50)));
    }

    /** النقاط اللي هتتكسب على مبلغ */
    public static function pointsFor(float $amount): int
    {
        return self::enabled() ? (int) floor(max(0, $amount) * self::pointsPerEgp()) : 0;
    }

    public static function valueOf(int $points): float
    {
        return round($points * self::pointValue(), 2);
    }

    /**
     * أقصى نقاط ينفع تتستخدم على مبلغ (بعد الكوبون) — بالجنيه والنقاط.
     * @return array{points: int, discount: float}
     */
    public static function redeemable(?User $user, float $amount): array
    {
        // الرصيد من قاعدة البيانات مباشرة (مش من نسخة قديمة في الذاكرة)
        $balance = $user ? (int) User::whereKey($user->id)->value('points') : 0;
        if (! self::enabled() || ! $user || self::pointValue() <= 0 || $balance < self::minRedeem()) {
            return ['points' => 0, 'discount' => 0.0];
        }

        $maxDiscount = round($amount * self::maxPercent() / 100, 2);
        $points = min($balance, (int) floor($maxDiscount / self::pointValue()));

        return $points >= self::minRedeem()
            ? ['points' => $points, 'discount' => self::valueOf($points)]
            : ['points' => 0, 'discount' => 0.0];
    }

    /** يسجّل حركة ويحدّث الرصيد (الرصيد ما ينزلش تحت الصفر) */
    public function record(User $user, string $type, int $points, ?Order $order = null, ?string $note = null, ?User $by = null): ?LoyaltyTransaction
    {
        if ($points === 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $type, $points, $order, $note, $by) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            $points = max($points, -$fresh->points);
            if ($points === 0) {
                return null;
            }
            $fresh->increment('points', $points);
            $user->points = $fresh->points;

            return LoyaltyTransaction::create([
                'user_id' => $user->id,
                'order_id' => $order?->id,
                'type' => $type,
                'points' => $points,
                'balance_after' => $fresh->points,
                'note' => $note,
                'created_by' => $by?->id,
                'created_at' => now(),
            ]);
        });
    }

    /** الطلب اتسلّم: نضيف النقاط (مرة واحدة) */
    public function earn(Order $order): void
    {
        if ($order->points_earned > 0 || ! $order->user) {
            return;
        }
        $order->loadMissing(['items.product' => fn ($q) => $q->withTrashed()->with('category.parent')]);
        $weighted = self::weightedBase($order->items->map(fn ($i) => [$i->product, $i->total]));
        $paid = (float) $order->total - (float) $order->delivery_fee;
        $points = $order->items->isEmpty()
            ? self::pointsFor($paid)
            : self::pointsForBase($weighted, (float) $order->subtotal, $paid);
        if ($points > 0 && $this->record($order->user, 'earn', $points, $order)) {
            $order->forceFill(['points_earned' => $points])->saveQuietly();
        }
    }

    /** الطلب اتلغى أو رجع: النقاط المستخدمة ترجع، والمكتسبة تتسحب */
    public function undo(Order $order, string $to): void
    {
        if (! $order->user) {
            return;
        }
        if ($order->points_used > 0 && ! $order->loyaltyRefunded()) {
            $this->record($order->user, 'refund', $order->points_used, $order, $to);
        }
        if ($to === 'returned' && $order->points_earned > 0) {
            $this->record($order->user, 'reverse', -$order->points_earned, $order, $to);
            $order->forceFill(['points_earned' => 0])->saveQuietly();
        }
    }
}
