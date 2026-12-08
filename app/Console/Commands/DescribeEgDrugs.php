<?php

namespace App\Console\Commands;

use App\Services\DrugInfo\EgDescriptions;
use Illuminate\Console\Command;

/**
 * يكتب وصف عربي وإنجليزي لمنتجات دليل الأدوية (الاستخدامات، المادة الفعالة، الشركة، الشكل والعبوة).
 * ما بيلمسش وصف كتبه الأدمن بإيده.
 */
class DescribeEgDrugs extends Command
{
    protected $signature = 'drugs:describe-eg';

    protected $description = 'Write Arabic/English descriptions for drug-database products that have none (or an auto one)';

    public function handle(): int
    {
        $n = EgDescriptions::fill();
        \Illuminate\Support\Facades\Cache::forget('sitemap.xml');
        $this->info("Descriptions written: {$n}.");

        return self::SUCCESS;
    }
}
