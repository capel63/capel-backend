<?php

namespace App\Console\Commands;

use App\Console\SingleRunCommand;
use App\Services\Admin\Campaigns;

class SendCampaigns extends SingleRunCommand
{
    protected $signature = 'capel:send-campaigns';

    protected $description = 'Send email campaigns that were started or whose scheduled time has come';

    public function handle(): int
    {
        $sent = Campaigns::run();
        if ($sent > 0) {
            $this->info("Sent {$sent} campaign(s).");
        }

        return self::SUCCESS;
    }
}
