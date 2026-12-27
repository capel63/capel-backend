<?php

namespace App\Console\Commands;

use App\Console\SingleRunCommand;
use App\Services\GoogleDrive\ImageSync;

class SyncImages extends SingleRunCommand
{
    protected $signature = 'capel:sync-images {kind : category, banner or slider} {--max=100 : The most jobs to process in this run}';

    protected $description = 'Upload waiting images of one kind to Google Drive and delete removed ones there';

    public function handle(ImageSync $sync): int
    {
        $kind = (string) $this->argument('kind');
        if (! isset(ImageSync::KINDS[$kind])) {
            $this->error('Unknown image kind. Use: '.implode(', ', array_keys(ImageSync::KINDS)));

            return self::INVALID;
        }
        $result = $sync->run($kind, max(1, (int) $this->option('max')));
        if ($result['skipped']) {
            $this->line("Another {$kind} image sync is still running; skipped.");
        } elseif ($result['processed'] > 0) {
            $this->info("Image sync processed {$result['processed']} job(s).");
        }

        return self::SUCCESS;
    }
}
