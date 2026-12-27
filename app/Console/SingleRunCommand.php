<?php

namespace App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

abstract class SingleRunCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $path = $this->lockPath();
        File::ensureDirectoryExists(dirname($path));
        $lock = @fopen($path, 'c') ?: throw new RuntimeException("Unable to open the lock file {$path}.");

        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                $this->line("{$this->getName()} is already running; skipped.");

                return self::SUCCESS;
            }

            return parent::execute($input, $output);
        } finally {
            fclose($lock);
        }
    }

    private function lockPath(): string
    {
        $key = implode('-', [$this->getName(), ...array_values(array_diff_key($this->arguments(), ['command' => true]))]);

        return storage_path('framework/cache/command-'.sha1($key).'.lock');
    }
}
