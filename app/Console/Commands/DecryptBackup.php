<?php

namespace App\Console\Commands;

use App\Console\SingleRunCommand;
use App\Services\GoogleDrive\TokenCipher;
use RuntimeException;

class DecryptBackup extends SingleRunCommand
{
    protected $signature = 'capel:decrypt-backup {file : The .sql.enc file downloaded from Google Drive}';

    protected $description = 'Turn an encrypted database backup back into a normal .sql file';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        $target = preg_replace('/\.enc$/', '', $file);
        if (! is_file($file) || $target === $file) {
            $this->error('Give the path of a .sql.enc backup file.');

            return self::FAILURE;
        }
        if (file_exists($target)) {
            $this->error("{$target} already exists.");

            return self::FAILURE;
        }
        try {
            $sql = TokenCipher::fromConfig()->decrypt(trim((string) file_get_contents($file)));
        } catch (RuntimeException) {
            $this->error('This backup cannot be opened with the current GOOGLE_TOKEN_ENCRYPTION_KEY.');

            return self::FAILURE;
        }
        file_put_contents($target, $sql);
        $this->info("Saved {$target}");

        return self::SUCCESS;
    }
}
