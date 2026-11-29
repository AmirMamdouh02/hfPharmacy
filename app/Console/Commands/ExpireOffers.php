<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

/** العروض اللي ميعادها خلص: سعر الخصم بيتشال والسعر بيرجع الأصلي */
class ExpireOffers extends Command
{
    protected $signature = 'offers:expire';

    protected $description = 'Remove sale prices whose end date has passed';

    public function handle(): int
    {
        $count = Product::withTrashed()
            ->whereNotNull('sale_ends_at')->where('sale_ends_at', '<=', now())
            ->update(['sale_price' => null, 'sale_ends_at' => null]);

        $this->info("Expired {$count} offer(s).");

        return self::SUCCESS;
    }
}
