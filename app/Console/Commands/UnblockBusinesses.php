<?php

namespace App\Console\Commands;

use App\Console\SingleRunCommand;
use App\Services\Admin\Businesses;

class UnblockBusinesses extends SingleRunCommand
{
    protected $signature = 'capel:unblock-businesses';

    protected $description = 'Unblock businesses whose 7-day temporary review has ended';

    public function handle(): int
    {
        $processed = Businesses::unblockExpired();
        if ($processed > 0) {
            $this->info("Unblocked {$processed} business(es).");
        }

        return self::SUCCESS;
    }
}
