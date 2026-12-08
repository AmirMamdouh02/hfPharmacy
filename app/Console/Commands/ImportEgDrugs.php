<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\DrugInfo\EgDrugCatalog;
use Illuminate\Console\Command;

/**
 * دليل الأدوية المصري كله كمنتجات: أول مرة بيضيف كل الأصناف، وبعد كده (كل يوم) بيحدّث الأسعار والبيانات
 * ويضيف الأصناف الجديدة اللي نزلت في الدليل.
 */
class ImportEgDrugs extends Command
{
    protected $signature = 'drugs:import-eg
        {--file= : Use a local CSV instead of downloading the latest one}
        {--update-only : Refresh linked products without adding new ones}
        {--limit=0 : Stop after this many rows (for trying it out)}';

    protected $description = 'Import / refresh every medicine from the Egyptian drug database as store products';

    public function handle(EgDrugCatalog $catalog): int
    {
        $file = $this->option('file');
        if (! $file) {
            $this->info('Downloading the latest Egyptian drug database…');
            $file = $catalog->download();
            $fallback = EgDrugCatalog::dir().'/eg_drugs.csv';
            if (! $file && is_file($fallback)) {
                $this->warn('Download failed, using the last downloaded copy.');
                $file = $fallback;
            }
        }
        if (! $file || ! is_file($file)) {
            $this->error('No data file. Check the internet connection and try again.');

            return self::FAILURE;
        }

        $stats = $catalog->import($file, ! $this->option('update-only'), (int) $this->option('limit'),
            fn ($s) => $this->output->write("\r  added {$s['created']}…"));
        $this->newLine();

        Setting::set('eg_drugs_synced_at', now()->toIso8601String());
        $this->info(sprintf('Added %d, updated %d (%d price changes), unchanged %d, skipped %d, new brands %d, descriptions written %d.',
            $stats['created'], $stats['updated'], $stats['repriced'], $stats['unchanged'], $stats['skipped'], $stats['brands'], $stats['described']));

        return self::SUCCESS;
    }
}
