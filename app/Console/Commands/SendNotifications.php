<?php

namespace App\Console\Commands;

use App\Services\Firebase\NotificationQueue;
use Illuminate\Console\Command;

class SendNotifications extends Command
{
    protected $signature = 'capel:send-notifications';

    protected $description = 'Send push notifications that were queued or whose scheduled time has come';

    public function handle(NotificationQueue $queue): int
    {
        $processed = $queue->run();
        if ($processed > 0) {
            $this->info("Processed {$processed} notification(s).");
        }

        return self::SUCCESS;
    }
}
