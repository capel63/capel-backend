<?php

namespace App\Console\Commands;

use App\Console\SingleRunCommand;
use App\Services\Business\ProductImageSync;

class SyncProductImages extends SingleRunCommand
{
    protected $signature = 'capel:sync-product-images {--max=100 : The most jobs to process in this run}';

    protected $description = 'Upload waiting product images to Google Drive and delete removed ones there';

    public function handle(ProductImageSync $sync): int
    {
        $result = $sync->run(max(1, (int) $this->option('max')));

        if ($result['skipped']) {
            $this->line('Another product image sync is still running; skipped.');
        } elseif ($result['processed'] > 0) {
            $this->info("Image sync processed {$result['processed']} job(s).");
        }

        return self::SUCCESS;
    }
}
