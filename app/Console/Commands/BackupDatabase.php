<?php

namespace App\Console\Commands;

use App\Console\SingleRunCommand;
use App\Services\Admin\AdminError;
use App\Services\Admin\DatabaseBackups;

class BackupDatabase extends SingleRunCommand
{
    protected $signature = 'capel:backup-database';

    protected $description = 'Create a full SQL backup of the database and store it in the connected Google Drive';

    public function handle(): int
    {
        try {
            $result = DatabaseBackups::daily();
        } catch (AdminError $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        if (! $result) {
            $this->line('Skipped: Google Drive is not connected.');

            return self::SUCCESS;
        }
        $this->info("Created backup '{$result['record']->fileName}' ({$result['size']}) in {$result['record']->drivePath}.");

        return self::SUCCESS;
    }
}
