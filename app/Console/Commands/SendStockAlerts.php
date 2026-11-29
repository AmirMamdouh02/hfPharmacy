<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\StockAlert;
use App\Notifications\BackInStockNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * بيدوّر على المنتجات اللي حد مستنيها ورجعت متوفرة، ويبعت للمستنيين رسالة.
 * بيشتغل كل 10 دقايق، فمش محتاج يتربط بكل مكان المخزون بيتغير فيه.
 */
#[Signature('stock-alerts:send')]
#[Description('Notify customers waiting for products that are back in stock')]
class SendStockAlerts extends Command
{
    public function handle(): int
    {
        $productIds = StockAlert::whereNull('notified_at')->distinct()->pluck('product_id');
        $sent = 0;

        Product::visible()->withAvailability()->whereKey($productIds)->get()
            ->filter->inStock()
            ->each(function (Product $product) use (&$sent) {
                StockAlert::with('user')->where('product_id', $product->id)->whereNull('notified_at')
                    ->each(function (StockAlert $alert) use ($product, &$sent) {
                        if ($alert->user && $alert->user->phone === $alert->phone) {
                            $alert->user->notify(new BackInStockNotification($product));
                        } else {
                            Notification::route('sms', $alert->phone)->notify(new BackInStockNotification($product, $alert->locale));
                        }
                        $alert->update(['notified_at' => now()]);
                        $sent++;
                    });
            });

        $this->info("Sent {$sent} back-in-stock alert(s).");

        return self::SUCCESS;
    }
}
